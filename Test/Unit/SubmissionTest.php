<?php
declare(strict_types=1);

namespace RequestDesk\CaseStudy\Test\Unit;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Message\ManagerInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use OpenSearch\Client;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RequestDesk\CaseStudy\Api\CaseStudyRepositoryInterface;
use RequestDesk\CaseStudy\Api\Data\CaseStudyInterface;
use RequestDesk\CaseStudy\Model\OpenSearch\OpenSearchClient;
use RequestDesk\CaseStudy\Model\ResourceModel\StoreLink;
use RequestDesk\CaseStudy\Model\StorefrontConfig;
use RequestDesk\CaseStudy\Plugin\OpenSearchProfileSync;
use RequestDesk\CaseStudy\Plugin\PersistStoreAssignment;

class SubmissionTest extends TestCase
{
    private const HUB = 1;
    private const LISTING = 3;

    public static function assignments(): array
    {
        return [
            'hub submission goes to the listing website' => ['listing', false, [self::LISTING]],
            'no setting keeps the website it was posted from' => ['', false, [self::HUB]],
            'existing study keeps its website' => ['listing', true, null],
        ];
    }

    /** @dataProvider assignments */
    public function testMemberSubmissionWebsite(string $setting, bool $existing, ?array $expected): void
    {
        $links = $this->createMock(StoreLink::class);
        $links->method('hasAssignments')->willReturn($existing);
        if ($expected) {
            $links->expects(self::once())->method('saveStoreIds')->with(5, $expected);
        } else {
            $links->expects(self::never())->method('saveStoreIds');
        }
        $plugin = $this->assignmentPlugin($links, $setting);
        $repository = $this->createMock(CaseStudyRepositoryInterface::class);
        $plugin->beforeSave($repository, $this->study($existing ? 5 : null));
        $plugin->afterSave($repository, $this->study(5));
    }

    public function testUnknownWebsiteStopsTheSubmissionBeforeItIsSaved(): void
    {
        $plugin = $this->assignmentPlugin($this->createMock(StoreLink::class), 'gone');
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('not available right now');
        $plugin->beforeSave($this->createMock(CaseStudyRepositoryInterface::class), $this->study(null));
    }

    public static function areas(): array
    {
        return ['member' => ['frontend', 0], 'admin' => ['adminhtml', 1]];
    }

    /** @dataProvider areas */
    public function testSearchOutageDoesNotFailTheSave(string $area, int $warnings): void
    {
        $search = $this->createMock(OpenSearchClient::class);
        $search->method('getClient')->willThrowException(new \RuntimeException('No alive nodes'));
        $study = $this->study(5);
        self::assertSame($study, $this->syncPlugin($search, $area, 1, $warnings)
            ->afterSave($this->createMock(CaseStudyRepositoryInterface::class), $study));
    }

    /** @dataProvider areas */
    public function testSearchOutageDoesNotFailTheDelete(string $area, int $warnings): void
    {
        $search = $this->createMock(OpenSearchClient::class);
        $search->method('getClient')->willThrowException(new \RuntimeException('No alive nodes'));
        self::assertTrue($this->syncPlugin($search, $area, 1, $warnings)
            ->afterDelete($this->createMock(CaseStudyRepositoryInterface::class), true, $this->study(5)));
    }

    public function testDeleteRemovesTheSearchEntry(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())->method('delete')->with(['index' => 'stories', 'id' => 'abc']);
        $search = $this->createMock(OpenSearchClient::class);
        $search->method('getClient')->willReturn($client);
        $search->method('getIndexName')->willReturn('stories');
        self::assertTrue($this->syncPlugin($search, 'adminhtml', 0, 0)
            ->afterDelete($this->createMock(CaseStudyRepositoryInterface::class), true, $this->study(5)));
    }

    private function study(?int $id): CaseStudyInterface
    {
        $study = $this->createMock(CaseStudyInterface::class);
        $study->method('getEntityId')->willReturn($id);
        $study->method('getUuid')->willReturn('abc');
        return $study;
    }

    private function assignmentPlugin(StoreLink $links, string $setting): PersistStoreAssignment
    {
        $state = $this->createMock(State::class);
        $state->method('getAreaCode')->willReturn('frontend');
        $config = $this->createMock(StorefrontConfig::class);
        $config->method('getSubmissionStoreCode')->willReturn($setting);
        $stores = $this->createMock(StoreManagerInterface::class);
        $stores->method('getStore')->willReturnCallback(function ($code = null) {
            if ($code === 'gone') {
                throw new NoSuchEntityException();
            }
            $store = $this->createMock(StoreInterface::class);
            $store->method('getId')->willReturn($code === 'listing' ? self::LISTING : self::HUB);
            return $store;
        });
        return new PersistStoreAssignment($links, $this->createMock(RequestInterface::class), $state, $stores,
            $this->createMock(LoggerInterface::class), $config);
    }

    private function syncPlugin(OpenSearchClient $search, string $area, int $logged, int $warnings): OpenSearchProfileSync
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::exactly($logged))->method('critical');
        $messages = $this->createMock(ManagerInterface::class);
        $messages->expects(self::exactly($warnings))->method('addWarningMessage');
        $state = $this->createMock(State::class);
        $state->method('getAreaCode')->willReturn($area);
        return new OpenSearchProfileSync($search, $logger, $messages, $state);
    }
}
