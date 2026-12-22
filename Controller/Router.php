<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Controller;

use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\RouterInterface;
use Magento\Framework\Url;
use RequestDesk\CaseStudy\Model\StorefrontConfig as Config;
use RequestDesk\CaseStudy\Model\ResourceModel\StoreLink;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Maps /case-studies/<url-key> onto the detail action.
 *
 * Nothing is written to url_rewrite, so case studies become reachable as soon as they are published and
 * a changed url_key takes effect immediately.
 */
class Router implements RouterInterface
{
    /** @var string */
    private const FRONT_NAME = 'case-studies';

    /**
     * @param \Magento\Framework\App\ActionFactory $actionFactory
     * @param \RequestDesk\CaseStudy\Model\ResourceModel\StoreLink $storeLink
     * @param \RequestDesk\CaseStudy\Model\Config $config
     * @param \Magento\Store\Model\StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly ActionFactory $actionFactory,
        private readonly StoreLink $storeLink,
        private readonly Config $config,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * Match a case study URL key
     *
     * @param \Magento\Framework\App\RequestInterface $request
     * @return \Magento\Framework\App\ActionInterface|null
     */
    public function match(RequestInterface $request): ?ActionInterface
    {
        // A hidden article forwards to noroute with its original path intact.
        // Let Magento finish that forward instead of matching the URL again.
        if ($request->getActionName() === 'noroute' || $request->getModuleName() === self::FRONT_NAME) {
            return null;
        }

        $identifier = trim((string) $request->getPathInfo(), '/');
        $segments = explode('/', $identifier);
        if ($segments[0] !== self::FRONT_NAME || count($segments) > 2 || !$this->config->isEnabled()) {
            return null;
        }
        if (count($segments) === 1) {
            $request->setModuleName(self::FRONT_NAME)->setRouteName('casestudies')
                ->setControllerName('index')->setActionName('index');
            $request->setAlias(Url::REWRITE_REQUEST_PATH_ALIAS, $identifier);
            return $this->actionFactory->create(Index\Index::class);
        }

        $urlKey = $segments[1];
        $entityId = $this->storeLink->resolveUrlKey($urlKey, $this->getCurrentStoreId());

        if ($entityId === null) {
            return null;
        }

        // Base::matchModuleFrontName resolves the module by front name, not by route id.
        $request->setModuleName(self::FRONT_NAME)
            ->setRouteName('casestudies')->setControllerName('view')
            ->setActionName('index')
            ->setParam('id', $entityId)
            ->setParam('url_key', $urlKey);

        $request->setAlias(Url::REWRITE_REQUEST_PATH_ALIAS, $identifier);

        return $this->actionFactory->create(View\Index::class);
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
            return 0;
        }
    }
}
