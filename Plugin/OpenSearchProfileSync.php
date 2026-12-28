<?php
/**
 * Created by Qoliber
 *
 * @category    Qoliber
 * @package     RequestDesk_CaseStudy
 * @author      Jakub Winkler <jwinkler@qoliber.com>
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Plugin;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Phrase;
use Psr\Log\LoggerInterface;
use RequestDesk\CaseStudy\Api\CaseStudyRepositoryInterface;
use RequestDesk\CaseStudy\Api\Data\CaseStudyInterface;
use RequestDesk\CaseStudy\Model\OpenSearch\OpenSearchClient;

/**
 * Keeps the search index in step with the case studies.
 *
 * The record is already written when these plugins run, so a search failure must not fail the save or delete. It is
 * logged, and admins are told. Stale entries are never shown: search results are checked against the database.
 */
class OpenSearchProfileSync
{
    /**
     * @param \RequestDesk\CaseStudy\Model\OpenSearch\OpenSearchClient $openSearchClient
     * @param \Psr\Log\LoggerInterface $logger
     * @param \Magento\Framework\Message\ManagerInterface $messageManager
     * @param \Magento\Framework\App\State $appState
     */
    public function __construct(
        private readonly OpenSearchClient $openSearchClient,
        private readonly LoggerInterface $logger,
        private readonly ManagerInterface $messageManager,
        private readonly State $appState
    ) {
    }

    /**
     * After save plugin for case study repository
     *
     * @param \RequestDesk\CaseStudy\Api\CaseStudyRepositoryInterface $subject
     * @param \RequestDesk\CaseStudy\Api\Data\CaseStudyInterface $caseStudy
     * @return \RequestDesk\CaseStudy\Api\Data\CaseStudyInterface
     */
    public function afterSave(
        CaseStudyRepositoryInterface $subject,
        CaseStudyInterface $caseStudy
    ): CaseStudyInterface {
        try {
            $client = $this->openSearchClient->getClient();
            $indexName = $this->openSearchClient->getIndexName();

            $vendors = [];
            $integrations = [];

            foreach (explode(',', $caseStudy->getExtensionVendors() ?? '') as $vendor) {
                $vendors[] = [
                    'vendor' => $vendor
                ];
            }

            foreach (explode(',', $caseStudy->getIntegrations() ?? '') as $integration) {
                $integrations[] = [
                    'name' => $integration
                ];
            }

            $document = [
                'uuid' => $caseStudy->getUuid(),
                'position' => (int)$caseStudy->getPosition(),
                'is_active' => (int)$caseStudy->getIsActive(),
                'title' => $caseStudy->getTitle(),
                'url_key' => $caseStudy->getUrlKey(),
                'image' => $caseStudy->getImage(),
                'magento_version' => $caseStudy->getMagentoVersion(),
                'frontend_type' => $caseStudy->getFrontendType(),
                'vertical_types' => $caseStudy->getVerticalTypes(),
                'customer_focus' => $caseStudy->getCustomerFocus(),
                'regional_focus' => $caseStudy->getRegionalFocus(),
                'country_id' => $caseStudy->getCountryId(),
                'extension_vendors' => $vendors,
                'integrations' => $integrations,
                'hosting_stack' => $caseStudy->getHostingStack(),
                'content' => $caseStudy->getContent(),
                'summary' => $caseStudy->getSummary(),
                'screenshots_list' => $caseStudy->getScreenshotsList(),
                'updated_at' => $caseStudy->getUpdatedAt()
                    ? (new \DateTime($caseStudy->getUpdatedAt()))->format('Y-m-d\TH:i:sP')
                    : (new \DateTime())->format('Y-m-d\TH:i:sP')
            ];

            if ($caseStudy->getIsActive()) {
                $client->index([
                    'index' => $indexName,
                    'id' => $caseStudy->getUuid(),
                    'body' => $document
                ]);
            } else {
                try {
                    $client->delete([
                        'index' => $indexName,
                        'id' => $caseStudy->getUuid()
                    ]);
                } catch (\Exception $e) {
                    // Ignore if document doesn't exist
                    if (strpos($e->getMessage(), 'not_found') === false) {
                        throw $e;
                    }
                }
            }
        } catch (\Throwable $e) {
            $this->report(
                $e,
                (int) $caseStudy->getEntityId(),
                __('The case study was saved, but search was not updated. Save it again once search is available.')
            );
        }

        return $caseStudy;
    }

    /**
     * After delete plugin for case study repository
     *
     * @param \RequestDesk\CaseStudy\Api\CaseStudyRepositoryInterface $subject
     * @param bool $result
     * @param \RequestDesk\CaseStudy\Api\Data\CaseStudyInterface $caseStudy
     * @return bool
     */
    public function afterDelete(
        CaseStudyRepositoryInterface $subject,
        bool $result,
        CaseStudyInterface $caseStudy
    ): bool {
        try {
            $client = $this->openSearchClient->getClient();
            $indexName = $this->openSearchClient->getIndexName();

            try {
                $client->delete([
                    'index' => $indexName,
                    'id' => $caseStudy->getUuid()
                ]);
            } catch (\Exception $e) {
                // Ignore if document doesn't exist
                if (strpos($e->getMessage(), 'not_found') === false) {
                    throw $e;
                }
            }
        } catch (\Throwable $e) {
            $this->report(
                $e,
                (int) $caseStudy->getEntityId(),
                __('The case study was deleted, but its search entry could not be removed.')
            );
        }

        return $result;
    }

    /**
     * Record a search failure, and show it to admins
     *
     * @param \Throwable $failure
     * @param int $entityId
     * @param \Magento\Framework\Phrase $adminMessage
     * @return void
     */
    private function report(\Throwable $failure, int $entityId, Phrase $adminMessage): void
    {
        $this->logger->critical(
            sprintf('Search index not updated for case study %d: %s', $entityId, $failure->getMessage()),
            ['exception' => $failure]
        );

        try {
            $isAdmin = $this->appState->getAreaCode() === Area::AREA_ADMINHTML;
        } catch (LocalizedException $e) {
            $isAdmin = false;
        }
        if ($isAdmin) {
            $this->messageManager->addWarningMessage($adminMessage->render());
        }
    }
}
