<?php
declare(strict_types=1);

namespace RequestDesk\CaseStudy\Plugin;

use Magento\Framework\App\ActionInterface;
use Magento\Framework\Exception\NotFoundException;
use RequestDesk\CaseStudy\Model\StorefrontConfig;

/**
 * Answers every member submission address with a 404 when the store does not accept submissions.
 *
 * Hiding the links is not enough, because the addresses are the same on every store that runs this module.
 */
class RequireSubmissionsEnabled
{
    /**
     * @param \RequestDesk\CaseStudy\Model\StorefrontConfig $config
     */
    public function __construct(private readonly StorefrontConfig $config)
    {
    }

    /**
     * Stop before the action reads or writes anything
     *
     * @param \Magento\Framework\App\ActionInterface $subject
     * @return void
     * @throws \Magento\Framework\Exception\NotFoundException
     */
    public function beforeExecute(ActionInterface $subject): void
    {
        if (!$this->config->isSubmissionEnabled()) {
            throw new NotFoundException(__('Page not found.'));
        }
    }
}
