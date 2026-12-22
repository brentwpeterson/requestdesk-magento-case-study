<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Model\Filter;

use Magento\Framework\App\RequestInterface;

/**
 * The filters selected on the current request.
 *
 * Only values that exist in a facet's option list are honoured, so nothing from the query string ever
 * reaches a SQL condition unchecked.
 */
class AppliedFilters
{
    /** @var array<string, string[]>|null */
    private ?array $selected = null;

    /**
     * @param \Magento\Framework\App\RequestInterface $request
     * @param \RequestDesk\CaseStudy\Model\Filter\FacetPool $facetPool
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly FacetPool $facetPool
    ) {
    }

    /**
     * Get every selected value, keyed by facet code
     *
     * @return array<string, string[]>
     */
    public function getAll(): array
    {
        if ($this->selected !== null) {
            return $this->selected;
        }

        $this->selected = [];

        foreach ($this->facetPool->getFacets() as $code => $facet) {
            $requested = $this->request->getParam($code);

            if ($requested === null || $requested === '') {
                continue;
            }

            // Repeated parameters (code[]=a&code[]=b) rather than a comma joined string: option values such
            // as "Food, Beverage & Grocery" contain commas, so splitting on them silently destroyed the value
            // and the filter was dropped as unrecognised.
            $requested = is_array($requested) ? $requested : [$requested];

            $allowed = $facet->getOptions();
            $values = [];

            foreach ($requested as $value) {
                if (!is_scalar($value)) {
                    continue;
                }

                $value = trim((string) $value);

                if ($value !== '' && isset($allowed[$value])) {
                    $values[$value] = $value;
                }
            }

            if ($values !== []) {
                $this->selected[$code] = array_values($values);
            }
        }

        return $this->selected;
    }

    /**
     * Get the selected values for a facet
     *
     * @param string $code
     * @return string[]
     */
    public function getSelected(string $code): array
    {
        return $this->getAll()[$code] ?? [];
    }

    /**
     * Check whether a specific value is selected
     *
     * @param string $code
     * @param string $value
     * @return bool
     */
    public function isSelected(string $code, string $value): bool
    {
        return in_array($value, $this->getSelected($code), true);
    }

    /**
     * Check whether any filter is active
     *
     * @return bool
     */
    public function hasAny(): bool
    {
        return $this->getAll() !== [];
    }

    /**
     * Get the query string that results from toggling a value on or off
     *
     * @param string $code
     * @param string $value
     * @return array<string, string[]|null>
     */
    public function getToggledQuery(string $code, string $value): array
    {
        $selected = $this->getAll();
        $values = $selected[$code] ?? [];

        if (in_array($value, $values, true)) {
            $values = array_values(array_diff($values, [$value]));
        } else {
            $values[] = $value;
        }

        if ($values === []) {
            unset($selected[$code]);
        } else {
            $selected[$code] = $values;
        }

        return $this->toQuery($selected);
    }

    /**
     * Turn a set of selected values into query parameters
     *
     * Values are kept as arrays so they survive round tripping regardless of the characters they contain.
     *
     * @param array<string, string[]> $selected
     * @return array<string, string[]|null>
     */
    public function toQuery(array $selected): array
    {
        $query = [];
        foreach ($selected as $facetCode => $facetValues) {
            $query[$facetCode] = $facetValues;
        }

        // Any change to the filters puts the visitor back on page one.
        $query['p'] = null;

        return $query;
    }
}
