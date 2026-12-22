<?php
/**
 * Created by Qoliber
 *
 * @category    Qoliber
 * @package     RequestDesk_CaseStudy
 * @author      Jakub Winkler <jwinkler@qoliber.com>
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Model;

use Magento\Framework\Api\DataObjectHelper;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;
use RequestDesk\CaseStudy\Api\Data\CaseStudyInterface;
use RequestDesk\CaseStudy\Api\Data\CaseStudyInterfaceFactory;

class CaseStudy extends AbstractModel
{
    /**
     * @param \Magento\Framework\Model\Context $context
     * @param \Magento\Framework\Registry $registry
     * @param \Magento\Framework\Api\DataObjectHelper $dataObjectHelper
     * @param \RequestDesk\CaseStudy\Api\Data\CaseStudyInterfaceFactory $caseStudyDataFactory
     * @param \RequestDesk\CaseStudy\Model\ResourceModel\CaseStudy $resource
     * @param \Magento\Framework\Data\Collection\AbstractDb|null $resourceCollection
     * @param mixed[] $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        private readonly DataObjectHelper $dataObjectHelper,
        private readonly CaseStudyInterfaceFactory $caseStudyDataFactory,
        ResourceModel\CaseStudy $resource,
        AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    /**
     * Get DataModel
     *
     * @return \RequestDesk\CaseStudy\Api\Data\CaseStudyInterface
     */
    public function getDataModel(): CaseStudyInterface
    {
        $data = $this->getData();

        $dataObject = $this->caseStudyDataFactory->create();
        $this->dataObjectHelper->populateWithArray(
            $dataObject,
            $data,
            CaseStudyInterface::class
        );

        return $dataObject;
    }
}
