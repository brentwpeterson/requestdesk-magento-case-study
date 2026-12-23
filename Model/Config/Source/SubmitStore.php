<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Store views that can host the case study submission form.
 */
class SubmitStore implements OptionSourceInterface
{
    /**
     * @param \Magento\Store\Model\StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * Get the options, keyed by store code because store IDs can differ between environments
     *
     * @return array<int, array<string, mixed>>
     */
    public function toOptionArray(): array
    {
        $options = [['value' => '', 'label' => __('The website the visitor is on')]];
        foreach ($this->storeManager->getStores() as $store) {
            $website = $this->storeManager->getWebsite($store->getWebsiteId());
            $options[] = [
                'value' => $store->getCode(),
                'label' => $website->getName() . ' / ' . $store->getName(),
            ];
        }

        return $options;
    }
}
