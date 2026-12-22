<?php
declare(strict_types=1);

namespace RequestDesk\CaseStudy\Controller\Adminhtml\CaseStudy;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use RequestDesk\CaseStudy\Model\DraftGenerator;

class Generate extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'RequestDesk_CaseStudy::list';

    public function __construct(
        Action\Context $context,
        private readonly JsonFactory $json,
        private readonly DraftGenerator $generator
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $response = $this->json->create();
        try {
            $answers = array_filter((array) $this->getRequest()->getPost('answers'), 'is_string');
            return $response->setData(['draft' => $this->generator->generate($answers)]);
        } catch (\Throwable $e) {
            return $response->setHttpResponseCode(400)->setData(['error' => true]);
        }
    }
}
