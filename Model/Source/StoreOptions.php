<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Model\Source;

use Magento\Store\Model\Store;
use Magento\Store\Ui\Component\Listing\Column\Store\Options as MagentoStoreOptions;

/**
 * Store view options with an "All Store Views" entry, as used by CMS pages and blocks.
 */
class StoreOptions extends MagentoStoreOptions
{
    /**
     * Get options
     *
     * @return array<mixed>
     */
    public function toOptionArray(): array
    {
        if ($this->options !== null) {
            return $this->options;
        }

        $this->currentOptions['all_store_views'] = [
            'label' => __('All Store Views'),
            'value' => (string) Store::DEFAULT_STORE_ID,
        ];

        $this->generateCurrentOptions();

        $this->options = array_values($this->currentOptions);

        return $this->options;
    }
}
