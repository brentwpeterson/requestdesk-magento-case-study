<?php
/**
 * Created by Qoliber
 *
 * @category    Qoliber
 * @package     RequestDesk_CaseStudy
 * @author      Jakub Winkler <jwinkler@qoliber.com>
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use RequestDesk\CaseStudy\Model\Config;

class ExtensionVendor implements OptionSourceInterface
{
    /**
     * @param \RequestDesk\CaseStudy\Model\Config $config
     */
    public function __construct(
        private readonly Config $config
    ) {
    }

    /**
     * Get an option array
     *
     * @return array<mixed>
     */
    public function toOptionArray(): array
    {
        $options = [];
        $types = $this->config->getExtensionVendors();

        foreach ($types as $type) {
            $options[] = [
                'value' => $type['type'],
                'label' => __($type['type'])->render(),
            ];
        }

        return $options;
    }
}
