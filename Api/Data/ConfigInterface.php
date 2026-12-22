<?php
/**
 * Created by Qoliber
 *
 * @category    Qoliber
 * @package     RequestDesk_CaseStudy
 * @author      Jakub Winkler <jwinkler@qoliber.com>
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Api\Data;

/**
 * Case Study Config Interface
 */
interface ConfigInterface
{
    /**
     * Get Module Config
     *
     * @return mixed[]
     */
    public function getConfig(): array;
}
