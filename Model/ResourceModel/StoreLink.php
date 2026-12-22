<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\Store;

/**
 * Reads and writes the case study <-> store view links.
 */
class StoreLink
{
    /** @var string */
    public const TABLE = 'magentoassociation_casestudy_store';

    /**
     * @param \Magento\Framework\App\ResourceConnection $resourceConnection
     */
    public function __construct(
        private readonly ResourceConnection $resourceConnection
    ) {
    }

    /**
     * Get the store views a case study is published to
     *
     * @param int $entityId
     * @return int[]
     */
    public function getStoreIds(int $entityId): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->getTable(), 'store_id')
            ->where('entity_id = ?', $entityId);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Replace the store views a case study is published to
     *
     * Passing an empty array removes every assignment, which hides the case study from all store views.
     *
     * @param int $entityId
     * @param int[] $storeIds
     * @return void
     */
    public function saveStoreIds(int $entityId, array $storeIds): void
    {
        $connection = $this->resourceConnection->getConnection();
        $table = $this->getTable();

        $storeIds = array_values(array_unique(array_map('intval', $storeIds)));

        // Assigning "All Store Views" makes every other assignment redundant.
        if (in_array(Store::DEFAULT_STORE_ID, $storeIds, true)) {
            $storeIds = [Store::DEFAULT_STORE_ID];
        }

        if ($storeIds === $this->getStoreIds($entityId)) {
            return;
        }

        $connection->delete($table, ['entity_id = ?' => $entityId]);

        if ($storeIds === []) {
            return;
        }

        $connection->insertMultiple(
            $table,
            array_map(
                static fn (int $storeId): array => ['entity_id' => $entityId, 'store_id' => $storeId],
                $storeIds
            )
        );
    }

    /**
     * Check whether a case study has any store view assigned
     *
     * @param int $entityId
     * @return bool
     */
    public function hasAssignments(int $entityId): bool
    {
        return $this->getStoreIds($entityId) !== [];
    }

    /**
     * Resolve a URL key to a case study ID visible in the given store
     *
     * @param string $urlKey
     * @param int $storeId
     * @return int|null
     */
    public function resolveUrlKey(string $urlKey, int $storeId): ?int
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from(['cs' => $this->resourceConnection->getTableName('qoliber_casestudy_entity')], 'entity_id')
            ->join(
                ['cs_store' => $this->getTable()],
                'cs_store.entity_id = cs.entity_id',
                []
            )
            ->where('cs.url_key = ?', $urlKey)
            ->where('cs.is_active = ?', 1)
            ->where('cs_store.store_id IN (?)', [Store::DEFAULT_STORE_ID, $storeId])
            ->limit(1);

        $entityId = $connection->fetchOne($select);

        return $entityId === false || $entityId === null || $entityId === '' ? null : (int) $entityId;
    }

    /**
     * Get the resolved link table name
     *
     * @return string
     */
    public function getTableName(): string
    {
        return $this->resourceConnection->getTableName(self::TABLE);
    }

    /**
     * Get the resolved link table name
     *
     * @return string
     */
    private function getTable(): string
    {
        return $this->getTableName();
    }
}
