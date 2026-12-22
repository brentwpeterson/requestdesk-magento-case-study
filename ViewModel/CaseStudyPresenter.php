<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\ViewModel;

use Magento\Directory\Model\CountryFactory;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\DataObject;
use Magento\Framework\Filesystem;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Asset\Repository as AssetRepository;
use RequestDesk\CaseStudy\Model\MarkdownRenderer;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Reads a case study for the storefront templates.
 *
 * Accepts a DataObject so it works with both the collection items (Qoliber\...\Model\CaseStudy) and the
 * repository's data model (Qoliber\...\Model\Data\CaseStudy).
 */
class CaseStudyPresenter
{
    /** @var string Front name of the storefront route */
    public const ROUTE = 'case-studies';

    /** @var string */
    private const MEDIA_DIRECTORY = 'case_study';

    /** @var string */
    private const PLACEHOLDER = 'RequestDesk_CaseStudy::images/placeholder.svg';

    /** @var string[] The single value attributes shown as tags on a card */
    private const TAG_FIELDS = [
        'magento_version',
        'frontend_type',
        'vertical_types',
        'customer_focus',
        'regional_focus',
        'hosting_stack',
    ];

    /** @var array<string, string> */
    private array $countryNames = [];

    /** @var array<string, bool> */
    private array $mediaFileExists = [];

    /**
     * @param \Magento\Framework\UrlInterface $url
     * @param \Magento\Store\Model\StoreManagerInterface $storeManager
     * @param \Magento\Framework\View\Asset\Repository $assetRepository
     * @param \RequestDesk\CaseStudy\Model\MarkdownRenderer $markdownRenderer
     * @param \Magento\Directory\Model\CountryFactory $countryFactory
     * @param \Magento\Framework\Filesystem $filesystem
     */
    public function __construct(
        private readonly \RequestDesk\CaseStudy\Model\Article $article,
        private readonly UrlInterface $url,
        private readonly StoreManagerInterface $storeManager,
        private readonly AssetRepository $assetRepository,
        private readonly MarkdownRenderer $markdownRenderer,
        private readonly CountryFactory $countryFactory,
        private readonly Filesystem $filesystem
    ) {
    }

    /**
     * Get the public URL of a case study
     *
     * @param \Magento\Framework\DataObject $caseStudy
     * @return string
     */
    public function getUrl(DataObject $caseStudy): string
    {
        return $this->article->address($caseStudy->getData());
    }

    /**
     * Get the URL of the listing page
     *
     * @return string
     */
    public function getListUrl(): string
    {
        return $this->url->getUrl(null, ['_direct' => self::ROUTE]);
    }

    /**
     * Get the logo URL, falling back to the placeholder shipped with the Qoliber module
     *
     * @param \Magento\Framework\DataObject $caseStudy
     * @param bool $thumbnail
     * @return string
     */
    public function getImageUrl(DataObject $caseStudy, bool $thumbnail = false): string
    {
        if ($caseStudy->getData('featured_image')) {
            return \RequestDesk\Blog\Block\ImageUrl::resolve($caseStudy->getData('featured_image'), $this->storeManager);
        }
        $image = (string) $caseStudy->getData('image');
        $directory = $thumbnail ? self::MEDIA_DIRECTORY . '/thumbnails' : self::MEDIA_DIRECTORY;

        // A record can name an image whose file was never uploaded to this environment, so check the file
        // rather than only the column: otherwise the card renders a broken image instead of the placeholder.
        if ($image === '' || !$this->mediaFileExists($directory . '/' . $image)) {
            return $this->assetRepository->getUrl(self::PLACEHOLDER);
        }

        try {
            $mediaUrl = $this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_MEDIA);
        } catch (\Exception $e) {
            return $this->assetRepository->getUrl(self::PLACEHOLDER);
        }

        return $mediaUrl . $directory . '/' . $image;
    }

    /**
     * Check whether a file exists under the media directory
     *
     * @param string $relativePath
     * @return bool
     */
    private function mediaFileExists(string $relativePath): bool
    {
        if (isset($this->mediaFileExists[$relativePath])) {
            return $this->mediaFileExists[$relativePath];
        }

        try {
            $exists = $this->filesystem->getDirectoryRead(DirectoryList::MEDIA)->isExist($relativePath);
        } catch (\Exception $e) {
            $exists = false;
        }

        return $this->mediaFileExists[$relativePath] = $exists;
    }

    /**
     * Get the single value attributes to show as tags
     *
     * @param \Magento\Framework\DataObject $caseStudy
     * @return string[]
     */
    public function getTags(DataObject $caseStudy): array
    {
        $tags = [];

        foreach (self::TAG_FIELDS as $field) {
            $value = trim((string) $caseStudy->getData($field));

            if ($value !== '') {
                $tags[] = $value;
            }
        }

        return $tags;
    }

    /**
     * Get the integrations recorded against a case study
     *
     * @param \Magento\Framework\DataObject $caseStudy
     * @return string[]
     */
    public function getIntegrations(DataObject $caseStudy): array
    {
        return $this->splitList((string) $caseStudy->getData('integrations'));
    }

    /**
     * Get the extension vendors recorded against a case study
     *
     * @param \Magento\Framework\DataObject $caseStudy
     * @return string[]
     */
    public function getExtensionVendors(DataObject $caseStudy): array
    {
        return $this->splitList((string) $caseStudy->getData('extension_vendors'));
    }

    /**
     * Get the screenshot URLs, dropping anything that is not a valid URL
     *
     * @param \Magento\Framework\DataObject $caseStudy
     * @return string[]
     */
    public function getScreenshots(DataObject $caseStudy): array
    {
        $urls = preg_split('/\R/', (string) $caseStudy->getData('screenshots_list')) ?: [];

        return array_values(
            array_filter(
                array_map('trim', $urls),
                static fn (string $url): bool => (bool) filter_var($url, FILTER_VALIDATE_URL)
                    && (bool) preg_match('#^https?://#i', $url)
            )
        );
    }

    /**
     * Get the merchant's own store URL if it is safe to link to
     *
     * @param \Magento\Framework\DataObject $caseStudy
     * @return string
     */
    public function getStoreUrl(DataObject $caseStudy): string
    {
        $storeUrl = trim((string) $caseStudy->getData('store_url'));

        if (!filter_var($storeUrl, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $storeUrl)) {
            return '';
        }

        return $storeUrl;
    }

    /**
     * Get the country name for a case study
     *
     * @param \Magento\Framework\DataObject $caseStudy
     * @return string
     */
    public function getCountryName(DataObject $caseStudy): string
    {
        $countryId = trim((string) $caseStudy->getData('country_id'));

        if ($countryId === '') {
            return '';
        }

        if (!isset($this->countryNames[$countryId])) {
            $country = $this->countryFactory->create()->loadByCode($countryId);
            $this->countryNames[$countryId] = (string) ($country->getName() ?: $countryId);
        }

        return $this->countryNames[$countryId];
    }

    /**
     * Render the Markdown body as sanitised HTML
     *
     * @param \Magento\Framework\DataObject $caseStudy
     * @return string
     */
    public function getContentHtml(DataObject $caseStudy): string
    {
        return $this->markdownRenderer->render((string) $caseStudy->getData('content'));
    }

    /**
     * Split a stored comma separated list
     *
     * @param string $value
     * @return string[]
     */
    private function splitList(string $value): array
    {
        if (trim($value) === '') {
            return [];
        }

        return array_values(
            array_filter(
                array_map('trim', explode(',', $value)),
                static fn (string $item): bool => $item !== ''
            )
        );
    }
}
