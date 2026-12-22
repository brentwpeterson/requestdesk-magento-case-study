<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Controller\View;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\Page;
use RequestDesk\CaseStudy\Model\StorefrontConfig as Config;
use RequestDesk\CaseStudy\Model\CurrentCaseStudy;
use RequestDesk\CaseStudy\Model\ResourceModel\StoreLink;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use RequestDesk\CaseStudy\Api\CaseStudyRepositoryInterface;
use RequestDesk\CaseStudy\Api\Data\CaseStudyInterface;

/**
 * Public case study detail page.
 *
 * Normally reached through the pretty URL router, which has already resolved the URL key. The url_key
 * parameter is still honoured so /case-studies/view/index/url_key/<key> works too.
 */
class Index implements HttpGetActionInterface
{
    /**
     * @param \Magento\Framework\Controller\ResultFactory $resultFactory
     * @param \Magento\Framework\App\RequestInterface $request
     * @param \RequestDesk\CaseStudy\Api\CaseStudyRepositoryInterface $caseStudyRepository
     * @param \RequestDesk\CaseStudy\Model\ResourceModel\StoreLink $storeLink
     * @param \RequestDesk\CaseStudy\Model\CurrentCaseStudy $currentCaseStudy
     * @param \RequestDesk\CaseStudy\Model\Config $config
     * @param \Magento\Store\Model\StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly \RequestDesk\CaseStudy\Model\Article $article,
        private readonly ResultFactory $resultFactory,
        private readonly RequestInterface $request,
        private readonly CaseStudyRepositoryInterface $caseStudyRepository,
        private readonly StoreLink $storeLink,
        private readonly CurrentCaseStudy $currentCaseStudy,
        private readonly Config $config,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * Render the detail page
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute(): ResultInterface
    {
        $caseStudy = $this->config->isEnabled() ? $this->loadCaseStudy() : null;

        $article = $caseStudy ? $this->article->find((int) $caseStudy->getEntityId()) : null;
        if (!$article) {
            return $this->resultFactory->create(ResultFactory::TYPE_FORWARD)->forward('noroute');
        }
        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)
            ->setUrl($this->article->address($article))->setHttpResponseCode(301);
    }

    /**
     * Load the requested case study if it is published in this store view
     *
     * @return \RequestDesk\CaseStudy\Api\Data\CaseStudyInterface|null
     */
    private function loadCaseStudy(): ?CaseStudyInterface
    {
        $urlKey = trim((string) $this->request->getParam('url_key'));
        $entityId = (int) $this->request->getParam('id');

        // Re-check scope rather than trusting the id: the parameter is reachable directly.
        if ($urlKey !== '') {
            $entityId = (int) $this->storeLink->resolveUrlKey($urlKey, $this->getCurrentStoreId());
        } elseif ($entityId) {
            $storeIds = $this->storeLink->getStoreIds($entityId);
            $visible = in_array(Store::DEFAULT_STORE_ID, $storeIds, true)
                || in_array($this->getCurrentStoreId(), $storeIds, true);

            if (!$visible) {
                return null;
            }
        }

        if (!$entityId) {
            return null;
        }

        try {
            $caseStudy = $this->caseStudyRepository->getById($entityId);
        } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
            return null;
        }

        return $caseStudy->getIsActive() ? $caseStudy : null;
    }

    /**
     * Get the current store view ID
     *
     * @return int
     */
    private function getCurrentStoreId(): int
    {
        try {
            return (int) $this->storeManager->getStore()->getId();
        } catch (\Exception $e) {
            return Store::DEFAULT_STORE_ID;
        }
    }
}
