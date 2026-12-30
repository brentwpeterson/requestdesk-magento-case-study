<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Storefront configuration for the case study pages.
 */
class StorefrontConfig
{
    /** @var string */
    private const XML_PATH_ENABLED = 'casestudy_publisher/general/enabled';

    /** @var string */
    private const XML_PATH_PAGE_SIZE = 'casestudy_publisher/general/page_size';

    /** @var string */
    private const XML_PATH_HEADING = 'casestudy_publisher/general/heading';

    /** @var string */
    private const XML_PATH_INTRO = 'casestudy_publisher/general/intro';

    /** @var string */
    private const XML_PATH_CTA_HEADING = 'casestudy_publisher/submit_cta/heading';

    /** @var string */
    private const XML_PATH_CTA_TEXT = 'casestudy_publisher/submit_cta/text';

    /** @var string */
    private const XML_PATH_CTA_BUTTON = 'casestudy_publisher/submit_cta/button';

    /** @var string */
    private const XML_PATH_CTA_STORE = 'casestudy_publisher/submit_cta/store';

    /** @var string */
    private const XML_PATH_SUBMISSION_ENABLED = 'casestudy_publisher/submission/enabled';

    /** @var string */
    private const XML_PATH_SUBMISSION_STORE = 'casestudy_publisher/submission/store';

    /** @var string */
    private const XML_PATH_META_TITLE = 'casestudy_publisher/seo/meta_title';

    /** @var string */
    private const XML_PATH_META_DESCRIPTION = 'casestudy_publisher/seo/meta_description';

    /** @var string */
    private const XML_PATH_META_KEYWORDS = 'casestudy_publisher/seo/meta_keywords';

    /** @var int */
    private const DEFAULT_PAGE_SIZE = 12;

    /**
     * @param \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * Check whether the storefront pages are enabled for the current store
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE);
    }

    /**
     * Get the number of case studies shown per page
     *
     * @return int
     */
    public function getPageSize(): int
    {
        $pageSize = (int) $this->scopeConfig->getValue(self::XML_PATH_PAGE_SIZE, ScopeInterface::SCOPE_STORE);

        return $pageSize > 0 ? $pageSize : self::DEFAULT_PAGE_SIZE;
    }

    /**
     * Get the listing page heading
     *
     * @return string
     */
    public function getHeading(): string
    {
        return (string) ($this->scopeConfig->getValue(self::XML_PATH_HEADING, ScopeInterface::SCOPE_STORE)
            ?: __('Case Studies')->render());
    }

    /**
     * Get the listing page introduction copy
     *
     * @return string
     */
    public function getIntro(): string
    {
        return (string) $this->scopeConfig->getValue(self::XML_PATH_INTRO, ScopeInterface::SCOPE_STORE);
    }

    /**
     * Get the heading of the invitation to submit a case study
     *
     * @return string
     */
    public function getCtaHeading(): string
    {
        return trim((string) $this->scopeConfig->getValue(self::XML_PATH_CTA_HEADING, ScopeInterface::SCOPE_STORE));
    }

    /**
     * Get the text of the invitation to submit a case study
     *
     * @return string
     */
    public function getCtaText(): string
    {
        return trim((string) $this->scopeConfig->getValue(self::XML_PATH_CTA_TEXT, ScopeInterface::SCOPE_STORE));
    }

    /**
     * Get the invitation's button label. An empty label hides the invitation.
     *
     * @return string
     */
    public function getCtaButton(): string
    {
        return trim((string) $this->scopeConfig->getValue(self::XML_PATH_CTA_BUTTON, ScopeInterface::SCOPE_STORE));
    }

    /**
     * Get the code of the store view whose submission form the invitation opens. Empty means the current one.
     *
     * @return string
     */
    public function getCtaStoreCode(): string
    {
        return trim((string) $this->scopeConfig->getValue(self::XML_PATH_CTA_STORE, ScopeInterface::SCOPE_STORE));
    }

    /**
     * Check whether members may submit case studies
     *
     * @param string|null $storeCode Store view that hosts the form. Null means the current one.
     * @return bool
     */
    public function isSubmissionEnabled(?string $storeCode = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_SUBMISSION_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeCode
        );
    }

    /**
     * Get the code of the store view new member submissions belong to. Empty means the one they were posted from.
     *
     * @return string
     */
    public function getSubmissionStoreCode(): string
    {
        return trim((string) $this->scopeConfig->getValue(
            self::XML_PATH_SUBMISSION_STORE,
            ScopeInterface::SCOPE_STORE
        ));
    }

    /**
     * Get the listing page meta title
     *
     * @return string
     */
    public function getMetaTitle(): string
    {
        return (string) ($this->scopeConfig->getValue(self::XML_PATH_META_TITLE, ScopeInterface::SCOPE_STORE)
            ?: $this->getHeading());
    }

    /**
     * Get the listing page meta description
     *
     * @return string
     */
    public function getMetaDescription(): string
    {
        return (string) $this->scopeConfig->getValue(self::XML_PATH_META_DESCRIPTION, ScopeInterface::SCOPE_STORE);
    }

    /**
     * Get the listing page meta keywords
     *
     * @return string
     */
    public function getMetaKeywords(): string
    {
        return (string) $this->scopeConfig->getValue(self::XML_PATH_META_KEYWORDS, ScopeInterface::SCOPE_STORE);
    }
}
