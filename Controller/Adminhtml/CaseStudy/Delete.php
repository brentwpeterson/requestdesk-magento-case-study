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
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\View\Result\PageFactory;
use RequestDesk\CaseStudy\Api\CaseStudyRepositoryInterface;
use RequestDesk\CaseStudy\Helper\Data as CaseStudyManagerHelper;

class Delete extends Action
{
    public const ADMIN_RESOURCE = 'RequestDesk_CaseStudy::list';
    /**
     * @var \Magento\Framework\View\Result\PageFactory
     */
    protected PageFactory $resultPageFactory;

    /**
     * @var \RequestDesk\CaseStudy\Helper\Data
     */
    protected CaseStudyManagerHelper $helper;

    /**
     * @var \RequestDesk\CaseStudy\Api\CaseStudyRepositoryInterface
     */
    private CaseStudyRepositoryInterface $caseStudyRepository;

    /**
     * @param \Magento\Backend\App\Action\Context $context
     * @param \Magento\Framework\View\Result\PageFactory $resultPageFactory
     * @param \RequestDesk\CaseStudy\Helper\Data $helper
     * @param \RequestDesk\CaseStudy\Api\CaseStudyRepositoryInterface $caseStudyRepository
     */
    public function __construct(
        Context $context,
        PageFactory $resultPageFactory,
        CaseStudyManagerHelper $helper,
        CaseStudyRepositoryInterface $caseStudyRepository
    ) {
        parent::__construct($context);
        $this->resultPageFactory = $resultPageFactory;
        $this->helper = $helper;
        $this->caseStudyRepository = $caseStudyRepository;
    }

    /**
     * Delete action
     *
     * @return \Magento\Framework\App\ResponseInterface
     */
    public function execute(): ResponseInterface
    {
        $entityId = $this->getRequest()->getParam('entity_id');

        if ($entityId) {
            try {
                // Through the repository, so the search entry is removed too.
                $caseStudy = $this->caseStudyRepository->getById((int) $entityId);
                $this->caseStudyRepository->delete($caseStudy);
                if ($caseStudy->getImage()) {
                    $this->helper->deleteImage($caseStudy->getImage());
                }
                $this->helper->cacheMaintenance();
                $this->messageManager->addSuccessMessage(
                    __('The Qoliber CaseStudyManager has been deleted successfully')->render()
                );

                return $this->_redirect('*/*/');
            } catch (\Exception $e) {
                $this->messageManager->addErrorMessage($e->getMessage());

                return $this->_redirect('*/*/edit', ['entity_id' => $entityId]);
            }
        }

        $this->messageManager->addErrorMessage(__('This Case Study doesn\'t exist')->render());

        return $this->_redirect('*/*/');
    }
}
