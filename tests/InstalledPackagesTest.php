<?php

namespace Dannertrix\ArgusBundle\Tests;

use Dannertrix\ArgusBundle\InstalledPackages;
use PHPUnit\Framework\TestCase;

final class InstalledPackagesTest extends TestCase
{
    public function testJavaScript(): void
    {
        self::assertSame([
            ['name' => '@hotwired/turbo', 'version' => '8.0.23'],
            ['name' => 'bootstrap', 'version' => '5.3.9'],
            ['name' => 'chart.js', 'version' => '4.6.3'],
        ], (new InstalledPackages(__DIR__.'/app'))->findJavaScript());
    }

    public function testDirectPackages(): void
    {
        $packages = array_column((new InstalledPackages(__DIR__.'/app'))->find()['packages'], 'direct', 'name');

        self::assertTrue($packages['symfony/http-kernel']);
        self::assertFalse($packages['symfony/http-foundation']);
    }

    public function testWithoutFiles(): void
    {
        $packages = new InstalledPackages('/missing');

        self::assertNull($packages->findJavaScript());
        self::assertArrayNotHasKey('direct', $packages->find()['packages'][0]);
    }
}
