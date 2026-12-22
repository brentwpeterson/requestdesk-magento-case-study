<?php
declare(strict_types=1);

namespace RequestDesk\CaseStudy\Test\Unit;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use RequestDesk\Blog\Api\PostRepositoryInterface;
use RequestDesk\Blog\Model\Config;
use RequestDesk\Blog\Model\Post;
use RequestDesk\Blog\Model\PostFactory;
use RequestDesk\CaseStudy\Api\Data\CaseStudyInterface;
use RequestDesk\CaseStudy\Model\Article;
use RequestDesk\CaseStudy\Model\MarkdownRenderer;
use RequestDesk\CaseStudy\Model\ResourceModel\StoreLink;

class ArticleTest extends TestCase
{
    public static function approvals(): array
    {
        return [
            'new draft' => [0, 0, 1, true],
            'existing article' => [0, 42, 1, true],
            'repeated approval' => [42, 0, 1, true],
            'cross store' => [0, 42, 2, false],
            'conflicting link' => [42, 43, 1, false],
        ];
    }

    /** @dataProvider approvals */
    public function testApproval(int $current, int $requested, int $store, bool $valid): void
    {
        $db = $this->createMock(AdapterInterface::class);
        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($db);
        $resource->method('getTableName')->willReturnArgument(0);
        $select = $this->createMock(Select::class);
        foreach (['from', 'where', 'forUpdate'] as $name) {
            $select->method($name)->willReturnSelf();
        }
        $db->method('select')->willReturn($select);
        $db->method('fetchOne')->willReturnOnConsecutiveCalls(5, $current);
        $db->expects($this->exactly((int) ($valid && !$current)))->method('insert')
            ->with('requestdesk_case_study_article', ['entity_id' => 5, 'post_id' => 42]);
        $db->expects($this->exactly((int) $valid))->method('commit');
        $db->expects($this->exactly((int) !$valid))->method('rollBack');
        $stores = $this->createMock(StoreLink::class);
        $stores->method('getStoreIds')->willReturn([1]);
        $study = $this->createMock(CaseStudyInterface::class);
        $study->method('getEntityId')->willReturn(5);
        $post = $this->createMock(Post::class);
        $post->method('getStoreId')->willReturn($store);
        $post->method('getPostId')->willReturn(42);
        $create = !$requested && !$current;
        $post->expects($this->exactly((int) $create))->method('setData')
            ->with($this->callback(static fn(array $data) => $data['status'] === 0 && $data['store_id'] === 1));
        $posts = $this->createMock(PostRepositoryInterface::class);
        $posts->method('getById')->willReturn($post);
        $posts->expects($this->exactly((int) $create))->method('save')->willReturn($post);
        $factory = class_exists(PostFactory::class) ? $this->createMock(PostFactory::class)
            : $this->getMockBuilder(PostFactory::class)->addMethods(['create'])->getMock();
        $factory->method('create')->willReturn($post);
        $service = new Article($resource, $posts, $factory, $stores, $this->createMock(MarkdownRenderer::class),
            $this->createMock(Config::class), $this->createMock(UrlInterface::class),
            $this->createMock(StoreManagerInterface::class));
        if (!$valid) {
            $this->expectException(LocalizedException::class);
        }
        self::assertSame(42, $service->approve($study, $requested));
    }
}
