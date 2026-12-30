<?php
/**
 * Created by Qoliber
 *
 * @category    Qoliber
 * @package     RequestDesk_CaseStudy
 * @author      Jakub Winkler <jwinkler@qoliber.com>
 */

namespace RequestDesk\CaseStudy\Controller\Adminhtml\CaseStudy;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use RequestDesk\CaseStudy\Api\CaseStudyRepositoryInterface;
use RequestDesk\CaseStudy\Helper\Data as CaseStudyManagerHelper;
use RequestDesk\CaseStudy\Model\CaseStudy;
use RequestDesk\CaseStudy\Model\CaseStudyFactory;

class Save extends Action implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'RequestDesk_CaseStudy::list';
    /**
     * @param \Magento\Backend\App\Action\Context $context
     * @param \RequestDesk\CaseStudy\Model\CaseStudyFactory $caseStudyFactory
     * @param \RequestDesk\CaseStudy\Helper\Data $helper
     * @param \RequestDesk\CaseStudy\Api\CaseStudyRepositoryInterface $caseStudyRepository
     * @param \Magento\Framework\App\Request\DataPersistorInterface $dataPersistor
     */
    public function __construct(
        private readonly \Magento\Framework\App\ResourceConnection $resource,
        private readonly \RequestDesk\CaseStudy\Model\Article $article,
        protected Context $context,
        private readonly CaseStudyFactory $caseStudyFactory,
        private readonly CaseStudyManagerHelper $helper,
        private readonly CaseStudyRepositoryInterface $caseStudyRepository,
        private readonly DataPersistorInterface $dataPersistor
    ) {
        parent::__construct($context);
    }

    /**
     * Execute action
     *
     * @return \Magento\Framework\App\ResponseInterface|\Magento\Framework\Controller\ResultInterface
     */
    public function execute(): ResponseInterface|ResultInterface
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $data = $this->getRequest()->getParams();

        if ($data) {
            $id = $this->getRequest()->getParam('entity_id');
            /** @var CaseStudy $caseStudyModel */
            $caseStudyModel = $this->caseStudyFactory->create()->getDataModel();

            if ($id) {
                try {
                    $caseStudyModel = $this->caseStudyRepository->getById((int) $id);
                } catch (LocalizedException $e) {
                    $this->messageManager->addErrorMessage(__('This case study no longer exists.'));
                    return $resultRedirect->setPath('*/*/');
                }
            }

            if (isset($data['image']) && is_array($data['image'])) {
                if (isset($data['image'][0]['name'])) {
                    $data['image'] = $data['image'][0]['name'];
                } else {
                    $data['image'] = '';
                }
            }

            if (isset($data['extension_vendors']) && is_array($data['extension_vendors'])) {
                $data['extension_vendors'] = implode(',', array_filter($data['extension_vendors']));
            }

            if (isset($data['integrations']) && is_array($data['integrations'])) {
                $data['integrations'] = implode(',', array_filter($data['integrations']));
            }

            if (!empty($data['post_id']) && !preg_match('/^[1-9][0-9]*$/D', (string) $data['post_id'])) {
                $this->messageManager->addErrorMessage(__('Enter a valid Blog post ID.'));
                return $resultRedirect->setPath('*/*/edit', ['entity_id' => $id]);
            }
            if (empty($data['customer_id'])) {
                // Added by staff. An existing member study keeps its owner.
                unset($data['customer_id']);
            }
            unset($data['uuid']);
            $caseStudyModel->addData($data); // @phpstan-ignore-line

            try {
                $db = $this->resource->getConnection();
                $db->beginTransaction();
                try {
                    $saved = $this->caseStudyRepository->save($caseStudyModel);
                    if ($saved->getIsActive()) {
                        $postId = $this->article->approve($saved, (int) ($data['post_id'] ?? 0));
                    }
                    $db->commit();
                } catch (\Throwable $failure) {
                    $db->rollBack();
                    throw $failure;
                }
                if (isset($postId)) {
                    $this->messageManager->addSuccessMessage(__('Linked Blog post #%1. Manage publication in Blog.', $postId));
                }
                $this->helper->cacheMaintenance();
                $this->messageManager->addSuccessMessage(__('You saved the case study.')->render());
                $this->dataPersistor->clear('casestudy');

                if ($this->getRequest()->getParam('back')) {
                    // @phpstan-ignore-next-line
                    return $resultRedirect->setPath('*/*/edit', ['entity_id' => $saved->getEntityId()]);
                }

                return $resultRedirect->setPath('*/*/');
            } catch (LocalizedException $e) {
                $this->messageManager->addErrorMessage($e->getMessage());
            } catch (\Exception $e) {
                $this->messageManager->addExceptionMessage(
                    $e,
                    __('Something went wrong while saving the case study. %1', $e->getMessage())->render()
                );
            }

            $this->dataPersistor->set('casestudy', $data);
            return $resultRedirect->setPath('*/*/edit', ['entity_id' => $id]);
        }

        return $resultRedirect->setPath('*/*/');
    }
}
