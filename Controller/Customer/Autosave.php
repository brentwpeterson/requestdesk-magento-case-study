<?php
declare(strict_types=1);

namespace RequestDesk\CaseStudy\Controller\Customer;

use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Data\Form\FormKey\Validator;
use RequestDesk\CaseStudy\Model\Worksheet;

class Autosave implements HttpPostActionInterface
{
    public function __construct(
        private readonly Session $session,
        private readonly RequestInterface $request,
        private readonly Validator $validator,
        private readonly JsonFactory $json,
        private readonly Worksheet $worksheet
    ) {
    }

    public function execute()
    {
        $result = $this->json->create();
        if (!$this->session->isLoggedIn() || !$this->validator->validate($this->request)) {
            return $result->setHttpResponseCode(403)->setData(['saved' => false]);
        }
        try {
            $this->worksheet->save((int) $this->session->getCustomerId(),
                (int) $this->request->getParam('entity_id'), (array) $this->request->getParam('worksheet'));
            return $result->setData(['saved' => true]);
        } catch (\Exception $e) {
            return $result->setHttpResponseCode(400)->setData(['saved' => false]);
        }
    }
}
