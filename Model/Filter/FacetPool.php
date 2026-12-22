<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Model\Filter;

/**
 * The set of filters offered on the case study listing, declared in di.xml.
 */
class FacetPool
{
    /** @var \RequestDesk\CaseStudy\Model\Filter\Facet[]|null */
    private ?array $facets = null;

    /**
     * @param \RequestDesk\CaseStudy\Model\Filter\FacetFactory $facetFactory
     * @param array<string, array<string, mixed>> $facetDefinitions
     */
    public function __construct(
        private readonly FacetFactory $facetFactory,
        private readonly array $facetDefinitions = []
    ) {
    }

    /**
     * Get every configured facet, keyed by code
     *
     * @return array<string, \RequestDesk\CaseStudy\Model\Filter\Facet>
     */
    public function getFacets(): array
    {
        if ($this->facets !== null) {
            return $this->facets;
        }

        $this->facets = [];

        foreach ($this->facetDefinitions as $code => $definition) {
            if (empty($definition['options'])) {
                continue;
            }

            $this->facets[$code] = $this->facetFactory->create([
                'code' => $code,
                'label' => (string) ($definition['label'] ?? $code),
                'options' => $definition['options'],
                'multivalue' => (bool) ($definition['multivalue'] ?? false),
            ]);
        }

        return $this->facets;
    }

    /**
     * Get a single facet by code
     *
     * @param string $code
     * @return \RequestDesk\CaseStudy\Model\Filter\Facet|null
     */
    public function getFacet(string $code): ?Facet
    {
        return $this->getFacets()[$code] ?? null;
    }
}
