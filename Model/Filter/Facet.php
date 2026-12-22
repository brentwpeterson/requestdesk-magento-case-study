<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Model\Filter;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * A single filterable attribute on the case study listing.
 */
class Facet
{
    /**
     * @param string $code Request parameter and DB column name
     * @param string $label Sidebar heading
     * @param \Magento\Framework\Data\OptionSourceInterface $options
     * @param bool $multivalue Whether the column stores a comma separated list rather than a single value
     */
    public function __construct(
        private readonly string $code,
        private readonly string $label,
        private readonly OptionSourceInterface $options,
        private readonly bool $multivalue = false
    ) {
    }

    /**
     * Get the facet code
     *
     * @return string
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * Get the facet label
     *
     * @return \Magento\Framework\Phrase|string
     */
    public function getLabel(): \Magento\Framework\Phrase|string
    {
        return __($this->label);
    }

    /**
     * Check whether the underlying column stores a comma separated list
     *
     * @return bool
     */
    public function isMultivalue(): bool
    {
        return $this->multivalue;
    }

    /**
     * Get the selectable values, keyed by value with the label as the value
     *
     * @return array<string, string>
     */
    public function getOptions(): array
    {
        $options = [];

        foreach ($this->options->toOptionArray() as $option) {
            if (!isset($option['value']) || $option['value'] === '') {
                continue;
            }

            $options[(string) $option['value']] = (string) ($option['label'] ?? $option['value']);
        }

        asort($options, SORT_NATURAL | SORT_FLAG_CASE);

        return $options;
    }
}
