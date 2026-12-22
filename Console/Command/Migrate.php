<?php
declare(strict_types=1);

namespace RequestDesk\CaseStudy\Console\Command;

use Magento\Framework\App\ResourceConnection;
use RequestDesk\CaseStudy\Api\CaseStudyRepositoryInterface;
use RequestDesk\CaseStudy\Model\Article;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/** Only apply reviewed pairs. Exact slug matches are suggestions, never permission to publish. */
class Migrate extends Command
{
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly CaseStudyRepositoryInterface $studies,
        private readonly Article $article
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('requestdesk:case-study:match')
            ->setDescription('Report legacy studies and candidate Blog IDs. Writes require an explicit mapping and --apply.')
            ->addOption('map', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'StudyID:PostID or StudyID:draft')
            ->addOption('apply', null, InputOption::VALUE_NONE, 'Link approved records or create private drafts');
    }

    public static function mapping(array $options): array
    {
        $map = [];
        foreach ($options as $pair) {
            if (!preg_match('/^([1-9][0-9]*):(draft|[1-9][0-9]*)$/D', $pair, $match)
                || isset($map[$match[1]])) {
                throw new \InvalidArgumentException('Use each study ID once with a positive post ID or draft.');
            }
            $map[(int) $match[1]] = (int) $match[2];
        }
        return $map;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $map = self::mapping($input->getOption('map'));
        $apply = $input->getOption('apply');
        if ($apply && !$map) {
            throw new \InvalidArgumentException('No mappings supplied.');
        }
        $db = $this->resource->getConnection();
        $rows = $db->fetchAll($db->select()
            ->from($this->resource->getTableName('qoliber_casestudy_entity'), ['entity_id', 'url_key', 'is_active'])
            ->order('entity_id ASC'));
        $eligible = [];
        foreach ($rows as $row) {
            $id = (int) $row['entity_id'];
            $link = $this->article->linkedId($id);
            $ids = $db->fetchCol($db->select()->from($this->resource->getTableName('requestdesk_blog_post'), 'post_id')
                ->where('url_key = ?', (string) $row['url_key']));
            $output->writeln(sprintf('Study %d active=%d linked=%d candidates=%s requested=%s',
                $id, $row['is_active'], $link, implode(',', $ids) ?: '-',
                isset($map[$id]) ? ($map[$id] ?: 'draft') : '-'));
            if ($row['is_active'] && isset($map[$id])) {
                if (!$link && !$map[$id] && $ids) {
                    throw new \RuntimeException("Study $id has an existing slug match. Review before linking.");
                }
                $eligible[$id] = $map[$id];
            }
        }
        if (array_diff_key($map, $eligible)) {
            throw new \RuntimeException('A selected study is inactive or missing.');
        }
        if (!$apply) {
            $output->writeln('Preview only. No changes.');
            return 0;
        }
        $db->beginTransaction();
        try {
            foreach ($eligible as $id => $postId) {
                $study = $this->studies->getById($id);
                if (!$study->getIsActive()) {
                    throw new \RuntimeException("Study $id is no longer approved.");
                }
                $this->article->approve($study, $postId);
            }
            $db->commit();
        } catch (\Throwable $error) {
            $db->rollBack();
            throw $error;
        }
        $output->writeln('Mappings committed. Verify storefront and Blog status before cutover.');
        return 0;
    }
}
