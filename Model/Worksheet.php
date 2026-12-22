<?php
declare(strict_types=1);

namespace RequestDesk\CaseStudy\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;

class Worksheet
{
    public const QUESTIONS = [
        'merchant' => 'Who is the merchant? What do they sell and who helped?',
        'challenge' => 'What was difficult for customers or staff? Give one example.',
        'solution' => 'What changed in Magento, and why?',
        'results' => 'What improved? Include dates, sources and up to three before-and-after figures if available.',
        'quote' => 'Which exact quote and attribution have you been cleared to publish?',
        'permissions' => 'Which quotes and images have permission? These notes stay with the editor.',
        'transcript' => 'Paste an interview transcript for reference. Select approved excerpts for the answers above.',
        'draft' => 'Paste an existing draft to edit.',
    ];

    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    public function read(int $customer, int $study): array
    {
        $db = $this->resource->getConnection();
        $data = $db->fetchOne($db->select()->from($this->table(), 'answers')
            ->where('customer_id = ?', $customer)->where('study_id = ?', $study));
        return $data ? json_decode($data, true, 16, JSON_THROW_ON_ERROR) : [];
    }

    public function save(int $customer, int $study, array $input): void
    {
        $answers = array_intersect_key($input, self::QUESTIONS);
        $json = json_encode(array_filter($answers, 'is_string'), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        if ($customer < 1 || strlen($json) > 60000) {
            throw new LocalizedException(__('Sign in and keep the worksheet under 60 KB.'));
        }
        $this->resource->getConnection()->insertOnDuplicate($this->table(), [
            'customer_id' => $customer, 'study_id' => $study, 'answers' => $json,
        ], ['answers']);
    }

    public function clear(int $customer, int $study): void
    {
        $this->resource->getConnection()->delete($this->table(), [
            'customer_id = ?' => $customer, 'study_id = ?' => $study,
        ]);
    }

    private function table(): string
    {
        return $this->resource->getTableName('requestdesk_case_study_worksheet');
    }
}
