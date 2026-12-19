<?php

namespace Dannertrix\ArgusBundle\Tests;

use Dannertrix\ArgusBundle\Settings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBag;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;

final class SettingsTest extends TestCase
{
    /**
     * @param array<string, mixed> $parameters
     */
    #[DataProvider('provideParameters')]
    public function testCheck(array $parameters, string $key, bool|string|null $expected): void
    {
        $settings = new Settings(new ContainerBag(new Container(new ParameterBag($parameters))));

        self::assertSame($expected, $settings->check()[$key]);
    }

    public static function provideParameters(): iterable
    {
        yield 'no secret' => [[], 'secret', 'missing'];
        yield 'placeholder' => [['kernel.secret' => 'ThisTokenIsNotSoSecretChangeIt'], 'secret', 'placeholder'];
        yield 'short secret' => [['kernel.secret' => 'd41d8cd98f'], 'secret', 'short'];
        yield 'good secret' => [['kernel.secret' => str_repeat('d41d8cd9', 4)], 'secret', 'ok'];
        yield 'cookie without a session' => [[], 'secure-cookie', null];
        yield 'cookie depends on the request' => [['session.storage.options' => ['cookie_secure' => 'auto']], 'secure-cookie', true];
        yield 'insecure cookie' => [['session.storage.options' => ['cookie_secure' => false]], 'secure-cookie', false];
        yield 'writable' => [['kernel.cache_dir' => sys_get_temp_dir()], 'writable-cache', true];
        yield 'missing directory' => [['kernel.logs_dir' => '/missing'], 'writable-logs', null];
    }
}
