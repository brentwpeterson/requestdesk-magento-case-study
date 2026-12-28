<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Plugin;

use Magento\Framework\App\Area;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\State;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use RequestDesk\CaseStudy\Model\ResourceModel\StoreLink;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use RequestDesk\CaseStudy\Api\CaseStudyRepositoryInterface;
use RequestDesk\CaseStudy\Api\Data\CaseStudyInterface;
use RequestDesk\CaseStudy\Model\StorefrontConfig;

/**
 * Keeps the case study <-> store links in step with saves.
 *
 * The Qoliber repository rebuilds its model through ExtensibleDataObjectConverter, which reflects over
 * CaseStudyInterface and therefore drops any field the interface does not declare. store_ids is captured
 * here, before that happens, and written once the entity ID is known.
 */
class PersistStoreAssignment
{
    /** @var string */
    public const FIELD = 'store_ids';

    /** @var int[]|null */
    private ?array $pendingStoreIds = null;

    /**
     * @param \RequestDesk\CaseStudy\Model\ResourceModel\StoreLink $storeLink
     * @param \Magento\Framework\App\RequestInterface $request
     * @param \Magento\Framework\App\State $appState
     * @param \Magento\Store\Model\StoreManagerInterface $storeManager
     * @param \Psr\Log\LoggerInterface $logger
     * @param \RequestDesk\CaseStudy\Model\StorefrontConfig $config
     */
    public function __construct(
        private readonly StoreLink $storeLink,
        private readonly RequestInterface $request,
        private readonly State $appState,
        private readonly StoreManagerInterface $storeManager,
        private readonly LoggerInterface $logger,
        private readonly StorefrontConfig $config
    ) {
    }

    /**
     * Capture the requested store views before the repository strips them
     *
     * @param \RequestDesk\CaseStudy\Api\CaseStudyRepositoryInterface $subject
     * @param \RequestDesk\CaseStudy\Api\Data\CaseStudyInterface $caseStudy
     * @return array<int, \RequestDesk\CaseStudy\Api\Data\CaseStudyInterface>
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function beforeSave(
        CaseStudyRepositoryInterface $subject,
        CaseStudyInterface $caseStudy
    ): array {
        $this->pendingStoreIds = $this->resolveRequestedStoreIds($caseStudy);
        if ($this->pendingStoreIds === null && !$caseStudy->getEntityId()) {
            // Resolved before the save, so a wrong setting stops here instead of leaving a study without a website.
            $this->pendingStoreIds = [$this->getSubmissionStoreId()];
        }

        return [$caseStudy];
    }

    /**
     * Write the store links now the entity ID is known
     *
     * @param \RequestDesk\CaseStudy\Api\CaseStudyRepositoryInterface $subject
     * @param \RequestDesk\CaseStudy\Api\Data\CaseStudyInterface $result
     * @return \RequestDesk\CaseStudy\Api\Data\CaseStudyInterface
     */
    public function afterSave(
        CaseStudyRepositoryInterface $subject,
        CaseStudyInterface $result
    ): CaseStudyInterface {
        $storeIds = $this->pendingStoreIds;
        $this->pendingStoreIds = null;

        $entityId = (int) $result->getEntityId();
        if (!$entityId) {
            return $result;
        }

        try {
            if ($storeIds === null) {
                // Nothing explicit was submitted. An existing case study keeps whatever it already had.
                if (!$this->storeLink->hasAssignments($entityId)) {
                    $this->storeLink->saveStoreIds($entityId, [$this->getSubmissionStoreId()]);
                }

                return $result;
            }

            $this->storeLink->saveStoreIds($entityId, $storeIds);
        } catch (\Exception $e) {
            // An approval cannot continue with stale scope.
            $this->logger->error(
                sprintf(
                    'Could not store the store view assignment for case study %d: %s',
                    $entityId,
                    $e->getMessage()
                )
            );
            throw $e;
        }

        return $result;
    }

    /**
     * Read the requested store views, or null when the caller did not express a preference
     *
     * Only the admin area may choose store views. A logged-in customer must not be able to publish their own
     * submission onto an arbitrary website by posting store_ids, so their input is ignored.
     *
     * @param \RequestDesk\CaseStudy\Api\Data\CaseStudyInterface $caseStudy
     * @return int[]|null
     */
    private function resolveRequestedStoreIds(CaseStudyInterface $caseStudy): ?array
    {
        if (!$this->isAdmin()) {
            return null;
        }

        if ($caseStudy instanceof DataObject && $caseStudy->hasData(self::FIELD)) {
            return $this->normaliseStoreIds($caseStudy->getData(self::FIELD));
        }

        $requested = $this->request->getParam(self::FIELD);

        return $requested === null ? null : $this->normaliseStoreIds($requested);
    }

    /**
     * Coerce submitted store views into a list of IDs
     *
     * @param mixed $storeIds
     * @return int[]
     */
    private function normaliseStoreIds(mixed $storeIds): array
    {
        if (is_string($storeIds)) {
            $storeIds = explode(',', $storeIds);
        }

        if (!is_array($storeIds)) {
            return [];
        }

        $storeIds = array_filter(
            array_map('trim', array_map('strval', $storeIds)),
            static fn (string $storeId): bool => $storeId !== '' && ctype_digit($storeId)
        );

        return array_values(array_unique(array_map('intval', $storeIds)));
    }

    /**
     * Check whether the current request is running in the admin area
     *
     * @return bool
     */
    private function isAdmin(): bool
    {
        try {
            return $this->appState->getAreaCode() === Area::AREA_ADMINHTML;
        } catch (LocalizedException $e) {
            return false;
        }
    }

    /**
     * Get the store view a member submission belongs to
     *
     * Members can sign in on a different website from the one that lists case studies, so the setting wins over
     * the store view the form was posted from.
     *
     * @return int
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    private function getSubmissionStoreId(): int
    {
        $code = $this->config->getSubmissionStoreCode();
        if ($code === '') {
            return $this->getCurrentStoreId();
        }

        try {
            return (int) $this->storeManager->getStore($code)->getId();
        } catch (LocalizedException $e) {
            $this->logger->critical(
                sprintf('Case study submissions are set to go to store view "%s", which does not exist.', $code)
            );
            throw new LocalizedException(
                __('Case study submissions are not available right now. Please contact us.'),
                $e
            );
        }
    }

    /**
     * Get the store view the save is happening in
     *
     * @return int
     */
    private function getCurrentStoreId(): int
    {
        try {
            return (int) $this->storeManager->getStore()->getId();
        } catch (\Exception $e) {
            return (int) $this->storeManager->getDefaultStoreView()?->getId();
        }
    }
}
