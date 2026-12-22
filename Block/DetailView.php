<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use RequestDesk\CaseStudy\Model\CurrentCaseStudy;
use RequestDesk\CaseStudy\ViewModel\CaseStudyPresenter;
use RequestDesk\CaseStudy\Api\Data\CaseStudyInterface;

/**
 * Case study detail page.
 */
class DetailView extends Template
{
    /**
     * @param \Magento\Framework\View\Element\Template\Context $context
     * @param \RequestDesk\CaseStudy\Model\CurrentCaseStudy $currentCaseStudy
     * @param \RequestDesk\CaseStudy\ViewModel\CaseStudyPresenter $presenter
     * @param mixed[] $data
     */
    public function __construct(
        Context $context,
        private readonly CurrentCaseStudy $currentCaseStudy,
        private readonly CaseStudyPresenter $presenter,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Get the case study being viewed
     *
     * @return \RequestDesk\CaseStudy\Api\Data\CaseStudyInterface|null
     */
    public function getCaseStudy(): ?CaseStudyInterface
    {
        return $this->currentCaseStudy->get();
    }

    /**
     * Get the helper used to read the case study in the template
     *
     * @return \RequestDesk\CaseStudy\ViewModel\CaseStudyPresenter
     */
    public function getPresenter(): CaseStudyPresenter
    {
        return $this->presenter;
    }
}
