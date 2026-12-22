<?php
/**
 * Created by Qoliber
 *
 * @category    Qoliber
 * @package     RequestDesk_CaseStudy
 * @author      Jakub Winkler <jwinkler@qoliber.com>
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Service;

use RequestDesk\CaseStudy\Model\OpenSearch\OpenSearchClient;
use RequestDesk\CaseStudy\Model\Article;
use RequestDesk\CaseStudy\Api\CaseStudySearchServiceInterface;
use RequestDesk\CaseStudy\Api\Data\OpenSearchQueryInterface;

class CaseStudySearchService implements CaseStudySearchServiceInterface
{
    public function __construct(
        private readonly Article $article,
        private readonly OpenSearchClient $search
    ) {
    }

    /**
     * Search Case Studies in NoSQL database
     *
     * @param \RequestDesk\CaseStudy\Api\Data\OpenSearchQueryInterface $filters
     * @return array|mixed[]
     */
    public function search(OpenSearchQueryInterface $filters): array
    {
        $client = $this->search->getClient();

        // @phpstan-ignore-next-line
        if ($client->indices()->exists(['index' => $this->search->getIndexName()])) {
            $must[] = ['match' => ['is_active' => 1]];

            $fields = [
                'hosting_stack' => $filters->getHostingStack(),
                'country_id' => $filters->getCountryId(),
                'magento_version' => $filters->getMagentoVersion(),
                'frontend_type' => $filters->getFrontendType(),
                'vertical_types' => $filters->getVerticalTypes(),
                'customer_focus' => $filters->getCustomerFocus(),
                'regional_focus' => $filters->getRegionalFocus(),
            ];

            $nestedFilters = [
                'integrations' => [
                    'values' => $filters->getIntegrations(),
                    'field' => 'integrations.name',
                ],
                'extension_vendors' => [
                    'values' => $filters->getExtensionVendors(),
                    'field' => 'extension_vendors.vendor',
                ],
            ];

            foreach ($fields as $field => $value) {
                if (!empty($value)) {
                    $must[] = ['match' => [$field => $value]];
                }
            }

            foreach ($nestedFilters as $path => $config) {
                foreach ((array) $config['values'] as $value) {
                    if (!empty($value)) {
                        $must[] = [
                            'nested' => [
                                'path' => $path,
                                'query' => [
                                    'bool' => [
                                        'must' => [
                                            ['term' => [$config['field'] => $value]]
                                        ]
                                    ]
                                ]
                            ]
                        ];
                    }
                }
            }

            $searchParams = [
                'index' => $this->search->getIndexName(),
                'body' => [
                    'query' => [
                        'bool' => [
                            'must' => $must
                        ]
                    ]
                ]
            ];

            // @phpstan-ignore-next-line
            $response = $client->search($searchParams);

            return $this->article->filterHits(array_column($response['hits']['hits'], '_source'));
        }

        return [];
    }
}
