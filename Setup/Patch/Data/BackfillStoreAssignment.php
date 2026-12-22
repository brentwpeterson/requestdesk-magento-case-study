<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use RequestDesk\CaseStudy\Model\ResourceModel\StoreLink;
use Magento\Store\Model\Store;

/**
 * Publishes the case studies that existed before store scoping to all store views.
 *
 * A case study with no rows in the link table is invisible on the storefront, so without this every
 * pre-existing record would disappear. "All Store Views" is used because the entity has never recorded
 * where it was submitted; narrow it down per record in the admin afterwards.
 */
class BackfillStoreAssignment implements DataPatchInterface
{
    /**
     * @param \Magento\Framework\Setup\ModuleDataSetupInterface $moduleDataSetup
     * @param \RequestDesk\CaseStudy\Model\ResourceModel\StoreLink $storeLink
     */
    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup,
        private readonly StoreLink $storeLink
    ) {
    }

    /**
     * Apply the patch
     *
     * @return $this
     */
    public function apply(): self
    {
        $this->moduleDataSetup->startSetup();

        $connection = $this->moduleDataSetup->getConnection();
        $entityTable = $this->moduleDataSetup->getTable('qoliber_casestudy_entity');
        $linkTable = $this->storeLink->getTableName();

        $select = $connection->select()
            ->from(['cs' => $entityTable], 'entity_id')
            ->joinLeft(
                ['cs_store' => $linkTable],
                'cs_store.entity_id = cs.entity_id',
                []
            )
            ->where('cs_store.entity_id IS NULL');

        $entityIds = array_map('intval', $connection->fetchCol($select));

        if ($entityIds !== []) {
            $connection->insertMultiple(
                $linkTable,
                array_map(
                    static fn (int $entityId): array => [
                        'entity_id' => $entityId,
                        'store_id' => Store::DEFAULT_STORE_ID,
                    ],
                    $entityIds
                )
            );
        }

        $this->moduleDataSetup->endSetup();

        return $this;
    }

    /**
     * @inheritDoc
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getAliases(): array
    {
        return ['MagentoAssociation\\CaseStudyPublisher\\Setup\\Patch\\Data\\BackfillStoreAssignment'];
    }
}
