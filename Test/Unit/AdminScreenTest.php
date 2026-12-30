<?php
declare(strict_types=1);

namespace RequestDesk\CaseStudy\Test\Unit;

use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RequestDesk\CaseStudy\Model\Article;
use RequestDesk\CaseStudy\Model\CaseStudy\DataProvider;
use RequestDesk\CaseStudy\Model\ResourceModel\StoreLink;
use RequestDesk\CaseStudy\Model\Worksheet;
use RequestDesk\CaseStudy\Plugin\AddStoreIdsToForm;
use RequestDesk\CaseStudy\Ui\Component\Listing\Column\Thumbnail;

class AdminScreenTest extends TestCase
{
    public function testSelectedStoreViewsMatchTheOptionType(): void
    {
        $links = $this->createMock(StoreLink::class);
        $links->method('getStoreIds')->with(2)->willReturn([1, 3]);
        $worksheet = $this->createMock(Worksheet::class);
        $worksheet->method('read')->willReturn([]);
        $plugin = new AddStoreIdsToForm($worksheet, $this->createMock(Article::class), $links);

        $result = $plugin->afterGetData($this->createMock(DataProvider::class), [2 => ['title' => 'Study']]);

        self::assertSame(['1', '3'], $result[2]['store_ids']);
    }

    public function testListPicturesUseTheUploadFolder(): void
    {
        $store = $this->createMock(Store::class);
        $store->method('getBaseUrl')->willReturn('https://example.com/media/');
        $stores = $this->createMock(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($store);
        $column = new Thumbnail(
            $this->createMock(ContextInterface::class),
            $this->createMock(UiComponentFactory::class),
            $stores,
            $this->createMock(LoggerInterface::class),
            [],
            ['name' => 'image']
        );

        $rows = $column->prepareDataSource(['data' => ['items' => [['image' => 'a.png'], ['image' => null]]]]);

        self::assertSame('https://example.com/media/case_study/a.png', $rows['data']['items'][0]['image_src']);
        self::assertSame('', $rows['data']['items'][1]['image_src']);
    }
}
