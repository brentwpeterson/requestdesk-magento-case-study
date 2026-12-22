<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Model;

use RequestDesk\CaseStudy\Api\Data\CaseStudyInterface;

/**
 * Carries the case study being viewed from the controller to the block, in place of the registry.
 */
class CurrentCaseStudy
{
    /** @var \RequestDesk\CaseStudy\Api\Data\CaseStudyInterface|null */
    private ?CaseStudyInterface $caseStudy = null;

    /**
     * Set the case study being viewed
     *
     * @param \RequestDesk\CaseStudy\Api\Data\CaseStudyInterface $caseStudy
     * @return void
     */
    public function set(CaseStudyInterface $caseStudy): void
    {
        $this->caseStudy = $caseStudy;
    }

    /**
     * Get the case study being viewed
     *
     * @return \RequestDesk\CaseStudy\Api\Data\CaseStudyInterface|null
     */
    public function get(): ?CaseStudyInterface
    {
        return $this->caseStudy;
    }
}
