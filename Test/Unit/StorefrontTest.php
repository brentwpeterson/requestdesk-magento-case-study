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

    public function testSignedOutVisitorReturnsToTheFormAfterSignIn(): void
    {
        $session = $this->getMockBuilder(\Magento\Customer\Model\Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['isLoggedIn', 'setBeforeAuthUrl'])
            ->getMock();
        $session->method('isLoggedIn')->willReturn(false);
        $session->expects(self::once())->method('setBeforeAuthUrl')->with('https://example.com/form');
        $url = $this->createMock(\Magento\Framework\UrlInterface::class);
        $url->method('getUrl')->willReturnMap([
            ['casestudy/customer/edit', [], 'https://example.com/form'],
            ['customer/account/create', null, 'https://example.com/create'],
        ]);
        $messages = $this->createMock(\Magento\Framework\Message\ManagerInterface::class);
        $messages->expects(self::once())->method('addComplexNoticeMessage')
            ->with('caseStudyCreateAccountMessage', ['url' => 'https://example.com/create']);
        $redirect = $this->createMock(\Magento\Framework\Controller\Result\Redirect::class);
        $redirect->expects(self::once())->method('setPath')->with('customer/account/login');
        $results = $this->createMock(\Magento\Framework\Controller\ResultFactory::class);
        $results->method('create')->willReturn($redirect);
        $controller = new \RequestDesk\CaseStudy\Controller\Customer\Edit(
            $results,
            $session,
            $this->createMock(\Magento\Framework\App\RequestInterface::class),
            $this->createMock(\RequestDesk\CaseStudy\Api\CaseStudyRepositoryInterface::class),
            $messages,
            $url
        );
        self::assertSame($redirect, $controller->execute());
    }

    /**
     * @dataProvider submitStores
     */
    public function testInvitationOpensTheFormOnTheConfiguredStore(string $storeCode, array $params): void
    {
        $config = $this->createMock(StorefrontConfig::class);
        $config->method('getCtaStoreCode')->willReturn($storeCode);
        $block = $this->getMockBuilder(\RequestDesk\CaseStudy\Block\ListView::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getUrl'])
            ->getMock();
        (new \ReflectionProperty(\RequestDesk\CaseStudy\Block\ListView::class, 'config'))->setValue($block, $config);
        $block->expects(self::once())->method('getUrl')->with('casestudy/customer/edit', $params)
            ->willReturn('https://example.com/form');
        self::assertSame('https://example.com/form', $block->getSubmitUrl());
    }

    public static function submitStores(): array
    {
        return ['current store' => ['', []], 'members website' => ['hub', ['_scope' => 'hub']]];
    }
}
