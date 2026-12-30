<?php
declare(strict_types=1);

namespace RequestDesk\CaseStudy\Test\Unit;

use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\NotFoundException;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\TestCase;
use RequestDesk\CaseStudy\Block\ListView;
use RequestDesk\CaseStudy\Model\StorefrontConfig;
use RequestDesk\CaseStudy\Plugin\RequireSubmissionsEnabled;

class SubmissionSwitchTest extends TestCase
{
    public function testSubmissionAddressesAreNotFoundWhenOff(): void
    {
        $this->expectException(NotFoundException::class);
        $this->guard(false);
    }

    public function testSubmissionAddressesWorkWhenOn(): void
    {
        $this->guard(true);
        $this->addToAssertionCount(1);
    }

    public function testEverySubmissionActionIsGuarded(): void
    {
        $xml = simplexml_load_file(dirname(__DIR__, 2) . '/etc/frontend/di.xml');
        $guarded = [];
        foreach ($xml->type as $type) {
            foreach ($type->plugin as $plugin) {
                if ((string) $plugin['type'] === RequireSubmissionsEnabled::class) {
                    $guarded[] = (string) $type['name'];
                }
            }
        }
        $actions = [];
        foreach (['Customer', 'Manage'] as $folder) {
            foreach (glob(dirname(__DIR__, 2) . "/Controller/$folder/*.php") as $file) {
                $actions[] = "RequestDesk\\CaseStudy\\Controller\\$folder\\" . basename($file, '.php');
            }
        }
        sort($guarded);
        sort($actions);
        self::assertSame($actions, $guarded);
    }

    public static function invitations(): array
    {
        return [
            'on here' => ['', ['' => true], 'Submit'],
            'off here' => ['', ['' => false], ''],
            'form on another website that accepts' => ['hub', ['' => false, 'hub' => true], 'Submit'],
            'form on another website that does not' => ['hub', ['' => true, 'hub' => false], ''],
        ];
    }

    /** @dataProvider invitations */
    public function testInvitationFollowsTheWebsiteThatHostsTheForm(string $store, array $on, string $expected): void
    {
        $config = $this->createMock(StorefrontConfig::class);
        $config->method('getCtaStoreCode')->willReturn($store);
        $config->method('getCtaButton')->willReturn('Submit');
        $config->method('isSubmissionEnabled')->willReturnCallback(static fn(?string $code = null) => $on[(string) $code]);
        $block = $this->getMockBuilder(ListView::class)->disableOriginalConstructor()->onlyMethods(['getUrl'])->getMock();
        (new \ReflectionProperty(ListView::class, 'config'))->setValue($block, $config);
        self::assertSame($expected, $block->getCtaButton());
    }

    public function testSwitchIsReadForTheRequestedStoreAndShipsOff(): void
    {
        $scope = $this->createMock(ScopeConfigInterface::class);
        $scope->expects(self::once())->method('isSetFlag')
            ->with('casestudy_publisher/submission/enabled', ScopeInterface::SCOPE_STORE, 'hub')->willReturn(true);
        self::assertTrue((new StorefrontConfig($scope))->isSubmissionEnabled('hub'));
        $defaults = simplexml_load_file(dirname(__DIR__, 2) . '/etc/config.xml')->default;
        self::assertSame('0', (string) $defaults->casestudy_publisher->submission->enabled);
        self::assertSame('', (string) $defaults->qoliber_casestudy->settings->marketing_team_email);
    }

    private function guard(bool $enabled): void
    {
        $config = $this->createMock(StorefrontConfig::class);
        $config->method('isSubmissionEnabled')->willReturn($enabled);
        (new RequireSubmissionsEnabled($config))->beforeExecute($this->createMock(ActionInterface::class));
    }
}
