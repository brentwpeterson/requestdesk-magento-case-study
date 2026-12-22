<?php
declare(strict_types=1);

namespace RequestDesk\CaseStudy\Test\Unit;

use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\Request\Http;
use Magento\Store\Model\StoreManagerInterface;
use OpenSearch\Client;
use OpenSearch\Namespaces\IndicesNamespace;
use PHPUnit\Framework\TestCase;
use RequestDesk\CaseStudy\Api\Data\OpenSearchQueryInterface;
use RequestDesk\CaseStudy\Controller\Router;
use RequestDesk\CaseStudy\Model\Article;
use RequestDesk\CaseStudy\Model\Data\OpenSearchQuery;
use RequestDesk\CaseStudy\Model\OpenSearch\OpenSearchClient;
use RequestDesk\CaseStudy\Model\ResourceModel\StoreLink;
use RequestDesk\CaseStudy\Model\StorefrontConfig;
use RequestDesk\CaseStudy\Service\CaseStudySearchService;

class StorefrontTest extends TestCase
{
    public function testCmsForwardCannotReenterTheCaseStudyRouter(): void
    {
        $request = $this->createMock(Http::class);
        $request->method('getModuleName')->willReturn('cms');
        $request->method('getPathInfo')->willReturn('/case-studies/draft');
        $config = $this->createMock(StorefrontConfig::class);
        $config->method('isEnabled')->willReturn(true);
        $links = $this->createMock(StoreLink::class);
        $links->expects(self::never())->method('resolveUrlKey');
        $router = new Router($this->createMock(ActionFactory::class), $links, $config,
            $this->createMock(StoreManagerInterface::class));
        self::assertNull($router->match($request));
    }

    public function testRestFiltersDeclareTypesForMagentoReflection(): void
    {
        foreach ((new \ReflectionClass(OpenSearchQueryInterface::class))->getMethods() as $method) {
            if (str_starts_with($method->name, 'get')) {
                self::assertStringContainsString('@return string', (string) $method->getDocComment(), $method->name);
            }
        }
    }

    public function testSearchUsesConfiguredIndexAndAppliesPublicationFilter(): void
    {
        $search = $this->createMock(OpenSearchClient::class);
        $client = $this->createMock(Client::class);
        $indices = $this->createMock(IndicesNamespace::class);
        $article = $this->createMock(Article::class);
        $search->method('getClient')->willReturn($client);
        $search->method('getIndexName')->willReturn('configured_stories');
        $client->method('indices')->willReturn($indices);
        $indices->expects(self::once())->method('exists')->with(['index' => 'configured_stories'])->willReturn(true);
        $client->expects(self::once())->method('search')->with(self::callback(
            static fn(array $query) => $query['index'] === 'configured_stories'
                && in_array(['match' => ['country_id' => 'US']], $query['body']['query']['bool']['must'], true)
        ))->willReturn(['hits' => ['hits' => [['_source' => ['uuid' => 'draft']]]]]);
        $article->expects(self::once())->method('filterHits')->with([['uuid' => 'draft']])->willReturn([]);
        $service = new CaseStudySearchService($article, $search);
        self::assertSame([], $service->search((new OpenSearchQuery())->setCountryId('US')));
    }
}
