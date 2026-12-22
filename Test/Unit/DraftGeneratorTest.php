<?php
declare(strict_types=1);

namespace RequestDesk\CaseStudy\Test\Unit;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\HTTP\Client\Curl;
use PHPUnit\Framework\TestCase;
use RequestDesk\CaseStudy\Model\DraftGenerator;

class DraftGeneratorTest extends TestCase
{
    public function testOnlyEditorFieldsGoToTheWizard(): void
    {
        $client = $this->createMock(Curl::class);
        $config = $this->createMock(ScopeConfigInterface::class);
        $config->method('getValue')->willReturn('ciphertext');
        $encryptor = $this->createMock(EncryptorInterface::class);
        $encryptor->method('decrypt')->willReturn('fake-token');
        $requests = [];
        $client->method('post')->willReturnCallback(static function ($url, $data) use (&$requests) {
            $requests[] = [$url, $data];
        });
        $client->method('getStatus')->willReturn(200);
        $client->method('getBody')->willReturnOnConsecutiveCalls(
            '{"success":true,"case_study":{"id":"abc"}}',
            '{"success":true}',
            '{"success":true,"content":"<p>First</p><p>Second</p>"}'
        );
        $result = (new DraftGenerator($client, $config, $encryptor))->generate([
            'merchant' => 'Consumer', 'challenge' => 'Long lines', 'permissions' => 'Private notes',
            'transcript' => 'Private transcript',
        ]);
        self::assertSame("First\n\nSecond", $result);
        self::assertCount(3, $requests);
        self::assertStringEndsWith('/abc/generate', $requests[2][0]);
        self::assertStringContainsString('Long lines', $requests[1][1]);
        self::assertStringNotContainsString('Private', json_encode($requests));
    }

    public function testNoCredentialsMakesNoRequest(): void
    {
        $client = $this->createMock(Curl::class);
        $client->expects($this->never())->method('post');
        $service = new DraftGenerator($client, $this->createMock(ScopeConfigInterface::class),
            $this->createMock(EncryptorInterface::class));
        $this->expectException(\InvalidArgumentException::class);
        $service->generate(['merchant' => 'Example']);
    }
}
