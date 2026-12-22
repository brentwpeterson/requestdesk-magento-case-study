<?php
/**
 * Created by Qoliber
 *
 * @category    Qoliber
 * @package     RequestDesk_CaseStudy
 * @author      Jakub Winkler <jwinkler@qoliber.com>
 */

namespace RequestDesk\CaseStudy\Block\Adminhtml\CaseStudy\Edit;

use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;
use RequestDesk\CaseStudy\Block\Adminhtml\CaseStudy\Edit\GenericButton;

class SaveButton extends GenericButton implements ButtonProviderInterface
{
    /**
     * Get the button data
     *
     * @return array<mixed>
     */
    public function getButtonData(): array
    {
        return [
            'label' => __('Save'),
            'class' => 'save primary',
            'data_attribute' => [
                'mage-init' => ['button' => ['event' => 'save']],
                'form-role' => 'save',
            ],
            'sort_order' => 30,
        ];
    }
}
