<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Sql\Expression;
use RequestDesk\CaseStudy\Model\Filter\AppliedFilters;
use RequestDesk\CaseStudy\Model\Filter\FacetPool;
use RequestDesk\CaseStudy\Model\ResourceModel\CaseStudy\Collection;
use RequestDesk\CaseStudy\Model\ResourceModel\CaseStudy\CollectionFactory;

/**
 * Builds the storefront case study collection: active, in scope for this store, and filtered.
 */
class CaseStudyList
{
    public function editorialCount(): int
    {
        if ($this->appliedFilters->hasAny()) {
            return 0;
        }
        $query = $this->article->editorial()->reset('columns')->columns(new Expression('COUNT(*)'));
        return (int) $this->resourceConnection->getConnection()->fetchOne($query);
    }

    /** Blog-only posts have no member facets. Fill the remaining slots after member cards. */
    public function page(Collection $members, int $page, int $size): array
    {
        $offset = ($page - 1) * $size;
        $count = (int) $members->getSize();
        $items = $offset < $count ? array_values($members->getItems()) : [];
        if (count($items) >= $size || $this->appliedFilters->hasAny()) {
            return $items;
        }
        $query = $this->article->editorial()->order(['p.created_at DESC', 'p.post_id DESC'])
            ->limit($size - count($items), max(0, $offset - $count));
        foreach ($this->resourceConnection->getConnection()->fetchAll($query) as $row) {
            $items[] = new \Magento\Framework\DataObject($row);
        }
        return $items;
    }

    /** @var string */
    private const ENTITY_TABLE = 'qoliber_casestudy_entity';

    /** @var array<string, array<string, int>>|null */
    private ?array $availableValues = null;

    /**
     * @param \RequestDesk\CaseStudy\Model\ResourceModel\CaseStudy\CollectionFactory $collectionFactory
     * @param \RequestDesk\CaseStudy\Model\Filter\AppliedFilters $appliedFilters
     * @param \RequestDesk\CaseStudy\Model\Filter\FacetPool $facetPool
     * @param \Magento\Framework\App\ResourceConnection $resourceConnection
     */
    public function __construct(
        private readonly \RequestDesk\CaseStudy\Model\Article $article,
        private readonly CollectionFactory $collectionFactory,
        private readonly AppliedFilters $appliedFilters,
        private readonly FacetPool $facetPool,
        private readonly ResourceConnection $resourceConnection
    ) {
    }

    /**
     * Get the filtered, store scoped collection
     *
     * @param int $pageSize
     * @param int $currentPage
     * @return \RequestDesk\CaseStudy\Model\ResourceModel\CaseStudy\Collection
     */
    public function getCollection(int $pageSize, int $currentPage): Collection
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('is_active', 1);
        $collection->getSelect()->joinInner(
            ['article' => $this->article->visible()],
            'article.entity_id = main_table.entity_id',
            ['post_id', 'article_key', 'article_title', 'article_summary']
        );

        $this->applyFilters($collection);

        $collection->setOrder('position', Collection::SORT_ORDER_ASC);
        $collection->setOrder('main_table.entity_id', Collection::SORT_ORDER_DESC);
        $collection->setPageSize($pageSize);
        $collection->setCurPage(max(1, $currentPage));

        return $collection;
    }

    /**
     * Get the facet values that actually occur in the current result set, with the number of matches
     *
     * A facet's own selection is left out of its own tally, so a visitor can still switch or add values
     * within a facet they have already used — which mirrors the OR-within-facet, AND-across-facets
     * behaviour of applyFilters().
     *
     * @return array<string, array<string, int>> Facet code => [value => count]
     */
    public function getAvailableValues(): array
    {
        if ($this->availableValues !== null) {
            return $this->availableValues;
        }

        $applied = $this->appliedFilters->getAll();

        // Facets constrained by the same set of other filters can share one query. With nothing selected
        // that collapses to a single query for every facet.
        $groups = [];
        foreach (array_keys($this->facetPool->getFacets()) as $code) {
            $others = $applied;
            unset($others[$code]);
            ksort($others);

            $key = json_encode($others);
            $groups[$key]['filters'] = $others;
            $groups[$key]['codes'][] = $code;
        }

        $this->availableValues = [];
        foreach ($groups as $group) {
            foreach ($this->tallyValues($group['codes'], $group['filters']) as $code => $values) {
                $this->availableValues[$code] = $values;
            }
        }

        return $this->availableValues;
    }

    /**
     * Count the occurrences of each value of the given facets under the given filters
     *
     * @param string[] $codes
     * @param array<string, string[]> $filters
     * @return array<string, array<string, int>>
     */
    private function tallyValues(array $codes, array $filters): array
    {
        $connection = $this->resourceConnection->getConnection();

        $select = $connection->select()
            ->from(['cs' => $this->resourceConnection->getTableName(self::ENTITY_TABLE)], $codes)
            ->where('cs.is_active = ?', 1)
            ->where('cs.entity_id IN (?)', new Expression($this->getStoreScopeSelect()->assemble()));

        foreach ($this->buildFilterConditions('cs', $filters) as $condition) {
            $select->where($condition);
        }

        $tally = array_fill_keys($codes, []);

        foreach ($connection->fetchAll($select) as $row) {
            foreach ($codes as $code) {
                $facet = $this->facetPool->getFacet($code);
                $raw = (string) ($row[$code] ?? '');

                // The multivalue columns hold a comma separated list, so each entry counts separately.
                $values = $facet !== null && $facet->isMultivalue() ? explode(',', $raw) : [$raw];

                foreach ($values as $value) {
                    $value = trim($value);

                    if ($value !== '') {
                        $tally[$code][$value] = ($tally[$code][$value] ?? 0) + 1;
                    }
                }
            }
        }

        return $tally;
    }

    private function getStoreScopeSelect()
    {
        return $this->article->visible()->reset('columns')->columns('l.entity_id');
    }

    /**
     * Apply the selected facet values
     *
     * @param \RequestDesk\CaseStudy\Model\ResourceModel\CaseStudy\Collection $collection
     * @return void
     */
    private function applyFilters(Collection $collection): void
    {
        foreach ($this->buildFilterConditions('main_table', $this->appliedFilters->getAll()) as $condition) {
            $collection->getSelect()->where($condition);
        }
    }

    /**
     * Build the SQL conditions for a set of selected facet values
     *
     * Facet codes come from di.xml rather than the request, and the values have already been checked
     * against each facet's option list, but they are still bound rather than interpolated.
     *
     * @param string $alias
     * @param array<string, string[]> $filters
     * @return string[]
     */
    private function buildFilterConditions(string $alias, array $filters): array
    {
        $connection = $this->resourceConnection->getConnection();
        $conditions = [];

        foreach ($filters as $code => $values) {
            $facet = $this->facetPool->getFacet($code);

            if ($facet === null || $values === []) {
                continue;
            }

            $column = $connection->quoteIdentifier($alias . '.' . $code);

            if (!$facet->isMultivalue()) {
                $conditions[] = $connection->quoteInto($column . ' IN (?)', $values);
                continue;
            }

            // extension_vendors and integrations hold a comma separated list, so match on set membership.
            $parts = [];
            foreach ($values as $value) {
                $parts[] = $connection->quoteInto(sprintf('FIND_IN_SET(?, %s)', $column), $value);
            }

            $conditions[] = '(' . implode(' OR ', $parts) . ')';
        }

        return $conditions;
    }

}
