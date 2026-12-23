<?php
/**
 * Created by Qoliber
 *
 * @category    Qoliber
 * @package     RequestDesk_CaseStudy
 * @author      Jakub Winkler <jwinkler@qoliber.com>
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Controller\Customer;

use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Result\Page;
use RequestDesk\CaseStudy\Api\CaseStudyRepositoryInterface;

class Edit implements HttpGetActionInterface
{
    /**
     * @param \Magento\Framework\Controller\ResultFactory $resultFactory
     * @param \Magento\Customer\Model\Session $customerSession
     * @param \Magento\Framework\App\RequestInterface $request
     * @param \RequestDesk\CaseStudy\Api\CaseStudyRepositoryInterface $caseStudyRepository
     * @param \Magento\Framework\Message\ManagerInterface $messageManager
     * @param \Magento\Framework\UrlInterface $url
     */
    public function __construct(
        private readonly ResultFactory $resultFactory,
        private readonly Session $customerSession,
        private readonly RequestInterface $request,
        private readonly CaseStudyRepositoryInterface $caseStudyRepository,
        private readonly ManagerInterface $messageManager,
        private readonly UrlInterface $url
    ) {
    }

    /**
     * Execute action based on a request and return result
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        if (!$this->customerSession->isLoggedIn()) {
            // Magento returns the visitor here after they sign in or create an account.
            $id = (int) $this->request->getParam('id');
            $this->customerSession->setBeforeAuthUrl(
                $this->url->getUrl('casestudy/customer/edit', $id ? ['id' => $id] : [])
            );
            if (!$id) {
                $this->messageManager->addComplexNoticeMessage(
                    'caseStudyCreateAccountMessage',
                    ['url' => $this->url->getUrl('customer/account/create')]
                );
            }
            $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
            $resultRedirect->setPath('customer/account/login'); // @phpstan-ignore-line
            return $resultRedirect;
        }

        try {
            $id = (int) $this->request->getParam('id');
            if ($id) {
                $caseStudy = $this->caseStudyRepository->getById($id);
                if ($caseStudy->getCustomerId() !== (int) $this->customerSession->getCustomerId()) {
                    throw new LocalizedException(__('You are not authorized to edit this case study.'));
                }
            }
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(__('This case study no longer exists.')->render());
            $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
            $resultRedirect->setPath('*/manage/'); // @phpstan-ignore-line

            return $resultRedirect;
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
            $resultRedirect->setPath('*/manage/'); // @phpstan-ignore-line

            return $resultRedirect;
        }

        /** @var Page $resultPage */
        $resultPage = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $resultPage->getConfig()->getTitle()->set(
            ($id ? __('Edit Case Study') : __('Submit Your Case Study'))->render()
        );

        return $resultPage;
    }
}
