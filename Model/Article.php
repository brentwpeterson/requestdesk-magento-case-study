<?php
declare(strict_types=1);

namespace RequestDesk\CaseStudy\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use RequestDesk\Blog\Api\Data\PostInterface;
use RequestDesk\Blog\Api\PostRepositoryInterface;
use RequestDesk\Blog\Block\PostUrl;
use RequestDesk\Blog\Model\Config as BlogConfig;
use RequestDesk\Blog\Model\PostFactory;
use RequestDesk\CaseStudy\Api\Data\CaseStudyInterface;
use RequestDesk\CaseStudy\Model\ResourceModel\StoreLink;

class Article
{
    private const LINK = 'requestdesk_case_study_article';

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly PostRepositoryInterface $posts,
        private readonly PostFactory $factory,
        private readonly StoreLink $stores,
        private readonly MarkdownRenderer $markdown,
        private readonly BlogConfig $config,
        private readonly UrlInterface $url,
        private readonly StoreManagerInterface $manager
    ) {
    }

    public function linkedId(int $id): int
    {
        $db = $this->resource->getConnection();
        return (int) $db->fetchOne($db->select()
            ->from($this->resource->getTableName(self::LINK), 'post_id')->where('entity_id = ?', $id));
    }

    /** Approval creates at most one draft. Never write to an existing article. */
    public function approve(CaseStudyInterface $study, int $requested): int
    {
        $id = (int) $study->getEntityId();
        $db = $this->resource->getConnection();
        $db->beginTransaction();
        try {
            $db->fetchOne($db->select()->from($this->resource->getTableName('qoliber_casestudy_entity'), 'entity_id')
                ->where('entity_id = ?', $id)->forUpdate(true));
            $current = $this->linkedId($id);
            $scope = array_map('intval', $this->stores->getStoreIds($id));
            if (!$scope || ($current && $requested && $current !== $requested)) {
                throw new LocalizedException(__('Check the assigned stores and existing article link.'));
            }
            if ($requested || $current) {
                $post = $this->posts->getById($requested ?: $current);
                if ($post->getStoreId() && $scope !== [$post->getStoreId()]) {
                    throw new LocalizedException(__('Match the case study store to the blog post.'));
                }
            } else {
                if (count($scope) !== 1) {
                    throw new LocalizedException(__('Choose one store view or All Store Views for the new article.'));
                }
                $post = $this->factory->create();
                $post->setData([
                    'title' => $study->getTitle(),
                    'url_key' => $study->getUrlKey(),
                    'short_description' => $study->getSummary(),
                    'content' => $this->markdown->render($study->getContent()),
                    'status' => PostInterface::STATUS_DRAFT,
                    'store_id' => reset($scope),
                ]);
                $post = $this->posts->save($post);
            }
            if (!$current) {
                $db->insert($this->resource->getTableName(self::LINK), [
                    'entity_id' => $id, 'post_id' => $post->getPostId(),
                ]);
            }
            $db->commit();
            return (int) $post->getPostId();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /** Shared visibility for directory, counts, legacy redirects and public API. */
    public function visible(): \Magento\Framework\DB\Select
    {
        $db = $this->resource->getConnection();
        $scope = [0, (int) $this->manager->getStore()->getId()];
        $query = $db->select()->distinct()
            ->from(['l' => $this->resource->getTableName(self::LINK)], ['entity_id', 'post_id'])
            ->join(['p' => $this->resource->getTableName('requestdesk_blog_post')], 'p.post_id=l.post_id',
                ['article_key' => 'url_key', 'article_title' => 'title', 'article_summary' => 'short_description'])
            ->join(['s' => $this->stores->getTableName()], 's.entity_id=l.entity_id', [])
            ->join(['c' => $this->resource->getTableName('qoliber_casestudy_entity')], 'c.entity_id=l.entity_id', ['uuid'])
            ->where('s.store_id IN (?)', $scope)->where('p.store_id IN (?)', $scope)
            ->where('c.is_active = 1')->where('p.status = ?', PostInterface::STATUS_PUBLISHED);
        if (!$this->config->isBlogEnabled()) {
            $query->where('1=0');
        }
        return $query;
    }

    /** Exclude every linked article, even when its member record is hidden. */
    public function editorial(): \Magento\Framework\DB\Select
    {
        $query = $this->resource->getConnection()->select()
            ->from(['p' => $this->resource->getTableName('requestdesk_blog_post')], [
                'post_id', 'article_key' => 'url_key', 'article_title' => 'title',
                'article_summary' => 'short_description', 'featured_image'
            ])
            ->join(['pc' => $this->resource->getTableName('requestdesk_blog_category_post')],
                'pc.post_id = p.post_id', [])
            ->join(['cat' => $this->resource->getTableName('requestdesk_blog_category')],
                'cat.category_id = pc.category_id', [])
            ->joinLeft(['l' => $this->resource->getTableName(self::LINK)], 'l.post_id = p.post_id', [])
            ->where('l.post_id IS NULL')
            ->where('cat.url_key = ?', 'case-studies')->where('cat.status = 1')
            ->where('p.store_id IN (?)', [0, (int) $this->manager->getStore()->getId()])
            ->where('p.status = ?', PostInterface::STATUS_PUBLISHED);
        if (!$this->config->isBlogEnabled()) {
            $query->where('1=0');
        }
        return $query;
    }

    public function find(int $id): ?array
    {
        return $this->resource->getConnection()->fetchRow($this->visible()->where('l.entity_id = ?', $id)) ?: null;
    }

    public function address(array $row): string
    {
        return PostUrl::fromKey((int) $row['post_id'], $row['article_key'], $this->url,
            $this->config->getUrlPrefix(), $this->config->getUrlSuffix());
    }

    public function publicCopy(CaseStudyInterface $study, array $row): CaseStudyInterface
    {
        $post = $this->posts->getById((int) $row['post_id']);
        $study->setTitle((string) $post->getTitle());
        $study->setContent((string) $post->getContent());
        $study->setSummary((string) $post->getShortDescription());
        $study->setData('article_url', $this->address($row));
        return $study;
    }

    public function filterHits(array $hits): array
    {
        $uuids = array_filter(array_column($hits, 'uuid'));
        if (!$uuids) {
            return [];
        }
        $visible = $this->resource->getConnection()->fetchAll($this->visible()->where('c.uuid IN (?)', $uuids));
        $allowed = array_column($visible, null, 'uuid');
        $results = [];
        foreach ($hits as $hit) {
            $row = $allowed[$hit['uuid'] ?? ''] ?? null;
            if ($row) {
                $post = $this->posts->getById((int) $row['post_id']);
                $hit['title'] = $post->getTitle();
                $hit['summary'] = $post->getShortDescription();
                $hit['content'] = $post->getContent();
                $results[] = $hit;
            }
        }
        return $results;
    }
}
