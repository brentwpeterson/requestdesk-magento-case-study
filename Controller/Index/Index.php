<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Controller\Index;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\Page;
use RequestDesk\CaseStudy\Model\StorefrontConfig as Config;

/**
 * Public case study listing.
 */
class Index implements HttpGetActionInterface
{
    /**
     * @param \Magento\Framework\Controller\ResultFactory $resultFactory
     * @param \RequestDesk\CaseStudy\Model\Config $config
     */
    public function __construct(
        private readonly ResultFactory $resultFactory,
        private readonly Config $config
    ) {
    }

    /**
     * Render the listing
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute(): ResultInterface
    {
        if (!$this->config->isEnabled()) {
            return $this->resultFactory->create(ResultFactory::TYPE_FORWARD)->forward('noroute'); // @phpstan-ignore-line
        }

        /** @var Page $resultPage */
        $resultPage = $this->resultFactory->create(ResultFactory::TYPE_PAGE);

        $pageConfig = $resultPage->getConfig();
        $pageConfig->getTitle()->set($this->config->getMetaTitle());
        $pageConfig->setMetadata('description', $this->config->getMetaDescription());
        $pageConfig->setMetadata('keywords', $this->config->getMetaKeywords());

        return $resultPage;
    }
}
