<?php
/**
 * Created by Qoliber
 *
 * @category    Qoliber
 * @package     RequestDesk_CaseStudy
 * @author      Jakub Winkler <jwinkler@qoliber.com>
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Api;

interface ConfigProviderInterface
{
    /**
     * Get module configuration
     *
     * @return mixed[]
     */
    public function getConfig(): array;
}
