<?php
declare(strict_types=1);

namespace RequestDesk\CaseStudy\Test\Unit;

use PHPUnit\Framework\TestCase;
use RequestDesk\CaseStudy\Console\Command\Migrate;

class MigrateTest extends TestCase
{
    public function testExplicitLinksAndDrafts(): void
    {
        self::assertSame([5 => 13, 8 => 0], Migrate::mapping(['5:13', '8:draft']));
        self::assertSame([], Migrate::mapping([]));
    }

    /** @dataProvider invalid */
    public function testRejectsBadMappings(array $pairs): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Migrate::mapping($pairs);
    }

    public static function invalid(): array
    {
        return [[['5:1', '5:draft']], [['0:4']], [['6:0']], [['1:']], [['7:publish']]];
    }
}
