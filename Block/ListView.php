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
use RequestDesk\CaseStudy\Model\StorefrontConfig as Config;
use RequestDesk\CaseStudy\Model\Filter\AppliedFilters;
use RequestDesk\CaseStudy\ViewModel\CaseStudyPresenter;

/**
 * Case study listing grid.
 */
class ListView extends Template
{
    /** @var \RequestDesk\CaseStudy\Model\ResourceModel\CaseStudy\Collection|null */
    private $collection = null;

    /**
     * @param \Magento\Framework\View\Element\Template\Context $context
     * @param \RequestDesk\CaseStudy\Model\CaseStudyList $caseStudyList
     * @param \RequestDesk\CaseStudy\Model\Config $config
     * @param \RequestDesk\CaseStudy\Model\Filter\AppliedFilters $appliedFilters
     * @param \RequestDesk\CaseStudy\ViewModel\CaseStudyPresenter $presenter
     * @param mixed[] $data
     */
    public function __construct(
        Context $context,
        private readonly CaseStudyList $caseStudyList,
        private readonly Config $config,
        private readonly AppliedFilters $appliedFilters,
        private readonly CaseStudyPresenter $presenter,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Get the case studies on the current page
     *
     * @return \Magento\Framework\DataObject[]
     */
    public function getCaseStudies(): array
    {
        return $this->caseStudyList->page(
            $this->getCollection(), $this->getCurrentPage(), $this->config->getPageSize()
        );
    }

    /**
     * Get the helper used to read a case study in the template
     *
     * @return \RequestDesk\CaseStudy\ViewModel\CaseStudyPresenter
     */
    public function getPresenter(): CaseStudyPresenter
    {
        return $this->presenter;
    }

    /**
     * Get the listing heading
     *
     * @return string
     */
    public function getHeading(): string
    {
        return $this->config->getHeading();
    }

    /**
     * Get the listing introduction copy
     *
     * @return string
     */
    public function getIntro(): string
    {
        return $this->config->getIntro();
    }

    /**
     * Get the heading of the invitation to submit a case study
     *
     * @return string
     */
    public function getCtaHeading(): string
    {
        return $this->config->getCtaHeading();
    }

    /**
     * Get the text of the invitation to submit a case study
     *
     * @return string
     */
    public function getCtaText(): string
    {
        return $this->config->getCtaText();
    }

    /**
     * Get the invitation's button label. Empty hides the invitation.
     *
     * The form can live on another website, so the switch is read for the website that hosts it.
     *
     * @return string
     */
    public function getCtaButton(): string
    {
        return $this->config->isSubmissionEnabled($this->config->getCtaStoreCode() ?: null)
            ? $this->config->getCtaButton()
            : '';
    }

    /**
     * Get the submission form URL. Signed-out visitors are sent to sign in first, then back to the form.
     *
     * Customer accounts can be separate per website, so the form can live on the website where members sign in.
     *
     * @return string
     */
    public function getSubmitUrl(): string
    {
        $storeCode = $this->config->getCtaStoreCode();

        return $this->getUrl('casestudy/customer/edit', $storeCode === '' ? [] : ['_scope' => $storeCode]);
    }

    /**
     * Get the total number of matching case studies
     *
     * @return int
     */
    public function getTotalCount(): int
    {
        return (int) $this->getCollection()->getSize() + $this->caseStudyList->editorialCount();
    }

    /**
     * Get the current page number
     *
     * @return int
     */
    public function getCurrentPage(): int
    {
        return max(1, (int) $this->getRequest()->getParam('p', 1));
    }

    /**
     * Get the number of pages
     *
     * @return int
     */
    public function getPageCount(): int
    {
        return (int) ceil($this->getTotalCount() / max(1, $this->config->getPageSize()));
    }

    /**
     * Get the URL for a given page of the listing, preserving active filters
     *
     * @param int $page
     * @return string
     */
    public function getPageUrl(int $page): string
    {
        $query = $this->appliedFilters->toQuery($this->appliedFilters->getAll());
        $query['p'] = $page > 1 ? $page : null;

        return $this->getListingUrl($query);
    }

    /**
     * Get the URL that clears every filter
     *
     * @return string
     */
    public function getClearFiltersUrl(): string
    {
        return $this->getListingUrl([]);
    }

    /**
     * Build a listing URL with the given query string
     *
     * @param array<string, string|int|string[]|null> $query
     * @return string
     */
    public function getListingUrl(array $query): string
    {
        // No _escape here: the templates put every URL through $escaper->escapeUrl(), and pre-escaping the
        // separator would leave &amp;amp; after that second pass.
        return $this->getUrl(null, ['_direct' => CaseStudyPresenter::ROUTE, '_query' => $query]);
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
     * Get the collection for the current page
     *
     * @return \RequestDesk\CaseStudy\Model\ResourceModel\CaseStudy\Collection
     */
    private function getCollection()
    {
        if ($this->collection === null) {
            $this->collection = $this->caseStudyList->getCollection(
                $this->config->getPageSize(),
                $this->getCurrentPage()
            );
        }

        return $this->collection;
    }
}
