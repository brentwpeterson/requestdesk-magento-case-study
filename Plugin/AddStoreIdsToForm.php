<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Plugin;

use RequestDesk\CaseStudy\Model\ResourceModel\StoreLink;
use RequestDesk\CaseStudy\Model\CaseStudy\DataProvider;

/**
 * Feeds the current store view assignment into the admin case study form.
 */
class AddStoreIdsToForm
{
    /**
     * @param \RequestDesk\CaseStudy\Model\ResourceModel\StoreLink $storeLink
     */
    public function __construct(
        private readonly \RequestDesk\CaseStudy\Model\Worksheet $worksheet,
        private readonly \RequestDesk\CaseStudy\Model\Article $article,
        private readonly StoreLink $storeLink
    ) {
    }

    /**
     * Add store_ids to each form record
     *
     * @param \RequestDesk\CaseStudy\Model\CaseStudy\DataProvider $subject
     * @param array<mixed> $result
     * @return array<mixed>
     */
    public function afterGetData(DataProvider $subject, array $result): array
    {
        foreach ($result as $entityId => $item) {
            if (!is_array($item) || isset($item[PersistStoreAssignment::FIELD])) {
                continue;
            }

            $answers = $this->worksheet->read((int) ($item['customer_id'] ?? 0), (int) $entityId);
            $result[$entityId]['permissions'] = $answers['permissions'] ?? '';
            $result[$entityId]['post_id'] = $this->article->linkedId((int) $entityId) ?: null;
            // The form compares by type and its option values are strings, so integers would show nothing selected.
            $result[$entityId][PersistStoreAssignment::FIELD] = array_map(
                'strval',
                $this->storeLink->getStoreIds((int) $entityId)
            );
        }

        return $result;
    }
}
