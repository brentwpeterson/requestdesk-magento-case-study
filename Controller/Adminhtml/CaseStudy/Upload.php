<?php
/**
 * Created by Qoliber
 *
 * @category    Qoliber
 * @package     RequestDesk_CaseStudy
 * @author      Jakub Winkler <jwinkler@qoliber.com>
 */

namespace RequestDesk\CaseStudy\Controller\Adminhtml\CaseStudy;

use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\MediaStorage\Model\File\UploaderFactory;
use Magento\Backend\App\Action;
use RequestDesk\CaseStudy\Helper\Data as CaseStudyManagerHelper;
use RequestDesk\CaseStudy\Model\ImageUploadCheck;

class Upload extends Action
{
    public const ADMIN_RESOURCE = 'RequestDesk_CaseStudy::list';
    /** @var string */
    public const CASESTUDY_DIRECTORY = 'case_study';

    /** @var string[] */
    public const FIELDS = [
        'image_path',
        'image_path_tablet',
        'image_path_mobile',
    ];

    /**
     * @var \Magento\MediaStorage\Model\File\UploaderFactory
     */
    protected UploaderFactory $fileUploaderFactory;

    /**
     * @var \Magento\Framework\App\Filesystem\DirectoryList
     */
    protected DirectoryList $directoryList;

    /**
     * @var \RequestDesk\CaseStudy\Helper\Data
     */
    protected CaseStudyManagerHelper $helper;

    /**
     * @param \Magento\Backend\App\Action\Context $context
     * @param \Magento\MediaStorage\Model\File\UploaderFactory $fileUploaderFactory
     * @param \Magento\Framework\App\Filesystem\DirectoryList $directory_list
     * @param \RequestDesk\CaseStudy\Helper\Data $helper
     * @param \RequestDesk\CaseStudy\Model\ImageUploadCheck $imageCheck
     */
    public function __construct(
        Action\Context $context,
        UploaderFactory $fileUploaderFactory,
        DirectoryList $directory_list,
        CaseStudyManagerHelper $helper,
        private readonly ImageUploadCheck $imageCheck
    ) {
        $this->fileUploaderFactory = $fileUploaderFactory;
        $this->directoryList = $directory_list;
        $this->helper = $helper;

        parent::__construct($context);
    }

    /**
     * Upload action
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute(): ResultInterface
    {
        try {
            $fileId = $this->getRequest()->getParam('param_name', false);
            /** @var \Magento\MediaStorage\Model\File\Uploader $uploader */
            $uploader = $this->fileUploaderFactory->create(['fileId' => $fileId]);
            $uploader->setFilesDispersion(false);
            $uploader->setFilenamesCaseSensitivity(false);
            $uploader->setAllowRenameFiles(true);
            $uploader->setAllowedExtensions(['jpg', 'jpeg', 'gif', 'png', 'webp']);
            $this->imageCheck->attach($uploader);
            $path = $this->directoryList->getPath('media') . DIRECTORY_SEPARATOR . self::CASESTUDY_DIRECTORY;
            $result = $uploader->save($path);
            $result['url'] = $this->helper->getImageUrl($result['file']);
        } catch (\Exception $e) {
            $result = ['error' => $e->getMessage(), 'errorCode' => $e->getCode()];
        }

        // @phpstan-ignore-next-line
        return $this->resultFactory->create(ResultFactory::TYPE_JSON)->setData($result);
    }
}
