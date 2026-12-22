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

use RequestDesk\CaseStudy\Api\Data\OpenSearchQueryInterface;

interface CaseStudySearchServiceInterface
{
    /**
     * Search PSL profiles using OpenSearch
     *
     * @param \RequestDesk\CaseStudy\Api\Data\OpenSearchQueryInterface $filters
     * @return mixed[]
     */
    public function search(OpenSearchQueryInterface $filters): array;
}
