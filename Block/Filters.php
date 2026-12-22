<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use RequestDesk\CaseStudy\Model\CaseStudyList;
use RequestDesk\CaseStudy\Model\Filter\AppliedFilters;
use RequestDesk\CaseStudy\Model\Filter\FacetPool;
use RequestDesk\CaseStudy\ViewModel\CaseStudyPresenter;

/**
 * Filter sidebar for the case study listing.
 *
 * Only values that actually occur in the current result set are offered, so no option can lead to an
 * empty listing.
 */
class Filters extends Template
{
    /** @var array<string, array<string, string>>|null */
    private ?array $options = null;

    /**
     * @param \Magento\Framework\View\Element\Template\Context $context
     * @param \RequestDesk\CaseStudy\Model\Filter\FacetPool $facetPool
     * @param \RequestDesk\CaseStudy\Model\Filter\AppliedFilters $appliedFilters
     * @param \RequestDesk\CaseStudy\Model\CaseStudyList $caseStudyList
     * @param mixed[] $data
     */
    public function __construct(
        Context $context,
        private readonly FacetPool $facetPool,
        private readonly AppliedFilters $appliedFilters,
        private readonly CaseStudyList $caseStudyList,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Get the filters that have at least one selectable value
     *
     * @return array<string, \RequestDesk\CaseStudy\Model\Filter\Facet>
     */
    public function getFacets(): array
    {
        $facets = [];

        foreach ($this->facetPool->getFacets() as $code => $facet) {
            if ($this->getOptions((string) $code) !== []) {
                $facets[$code] = $facet;
            }
        }

        return $facets;
    }

    /**
     * Get the selectable values for a filter, in the facet's configured order
     *
     * A value is offered when at least one case study in the current result set carries it. Anything the
     * visitor already has selected stays on the list even if it now matches nothing, otherwise there would
     * be no way to switch it off again.
     *
     * @param string $code
     * @return array<string, string> Value => label
     */
    public function getOptions(string $code): array
    {
        if ($this->options === null) {
            $this->options = $this->buildOptions();
        }

        return $this->options[$code] ?? [];
    }

    /**
     * Get the number of case studies behind a value
     *
     * @param string $code
     * @param string $value
     * @return int
     */
    public function getCount(string $code, string $value): int
    {
        return (int) ($this->caseStudyList->getAvailableValues()[$code][$value] ?? 0);
    }

    /**
     * Reduce every facet's configured options to the ones worth showing
     *
     * @return array<string, array<string, string>>
     */
    private function buildOptions(): array
    {
        $available = $this->caseStudyList->getAvailableValues();
        $options = [];

        foreach ($this->facetPool->getFacets() as $code => $facet) {
            $code = (string) $code;
            $inResults = $available[$code] ?? [];
            $selected = $this->appliedFilters->getSelected($code);
            $facetOptions = [];

            foreach ($facet->getOptions() as $value => $label) {
                $value = (string) $value;

                if (isset($inResults[$value]) || in_array($value, $selected, true)) {
                    $facetOptions[$value] = $label;
                }
            }

            $options[$code] = $facetOptions;
        }

        return $options;
    }

    /**
     * Check whether a value is currently selected
     *
     * @param string $code
     * @param string $value
     * @return bool
     */
    public function isSelected(string $code, string $value): bool
    {
        return $this->appliedFilters->isSelected($code, $value);
    }

    /**
     * Check whether any filter is active
     *
     * @return bool
     */
    public function hasActiveFilters(): bool
    {
        return $this->appliedFilters->hasAny();
    }

    /**
     * Get the URL that toggles a value on or off
     *
     * @param string $code
     * @param string $value
     * @return string
     */
    public function getToggleUrl(string $code, string $value): string
    {
        return $this->getListingUrl($this->appliedFilters->getToggledQuery($code, $value));
    }

    /**
     * Get the URL that clears every filter
     *
     * @return string
     */
    public function getClearUrl(): string
    {
        return $this->getListingUrl([]);
    }

    /**
     * Get a summary of the active filters for the "clear" control
     *
     * @return int
     */
    public function getActiveFilterCount(): int
    {
        return array_sum(array_map('count', $this->appliedFilters->getAll()));
    }

    /**
     * Build a listing URL with the given query string
     *
     * @param array<string, string|int|string[]|null> $query
     * @return string
     */
    private function getListingUrl(array $query): string
    {
        // No _escape here: the template puts every URL through $escaper->escapeUrl(), and pre-escaping the
        // separator would leave &amp;amp; after that second pass.
        return $this->getUrl(null, ['_direct' => CaseStudyPresenter::ROUTE, '_query' => $query]);
    }
}
