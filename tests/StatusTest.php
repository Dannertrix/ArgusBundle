<?php

namespace Dannertrix\ArgusBundle\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class StatusTest extends TestCase
{
    private const TOKEN = 'a-long-token-of-the-test';

    protected function tearDown(): void
    {
        unset($_ENV['ARGUS_TOKEN']);
        restore_exception_handler();
    }

    public function testReport(): void
    {
        $response = $this->request(self::TOKEN);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $report = json_decode($response->getContent(), true);
        self::assertSame([1, \PHP_VERSION, 'test_ok', false, true], [$report['argus'], $report['php'], $report['environment'], $report['debug'], $report['database']]);
        self::assertGreaterThan($report['disk']['free'], $report['disk']['total']);

        $dev = array_column($report['packages-dev'], null, 'name');
        self::assertSame(['name', 'version', 'notification-url'], array_keys($dev['phpunit/phpunit']));
        self::assertContains('symfony/http-kernel', array_column($report['packages'], 'name'));
    }

    #[DataProvider('provideWrongTokens')]
    public function testWrongToken(?string $token): void
    {
        $response = $this->request($token);
        $unknown = $this->request($token, path: '/_argus/unknown');

        self::assertSame(404, $response->getStatusCode());
        self::assertSame($unknown->getContent(), $response->getContent());
    }

    public static function provideWrongTokens(): iterable
    {
        yield 'missing' => [null];
        yield 'empty' => [''];
        yield 'wrong' => ['wrong'];
    }

    #[DataProvider('provideMissingSettings')]
    public function testWithoutTokenInTheEnvironment(?string $setting): void
    {
        self::assertSame(404, $this->request('', setting: $setting)->getStatusCode());
    }

    public static function provideMissingSettings(): iterable
    {
        yield 'missing' => [null];
        yield 'empty' => [''];
    }

    public function testOtherAddressesAreNotAffected(): void
    {
        self::assertSame(404, $this->request(self::TOKEN, path: '/_argus/status/more')->getStatusCode());
    }

    public function testDatabaseIsDown(): void
    {
        $response = $this->request(self::TOKEN, 'down');

        self::assertSame(200, $response->getStatusCode());
        self::assertFalse(json_decode($response->getContent(), true)['database']);
        self::assertStringNotContainsString('secret-path', $response->getContent());
    }

    public function testWithoutDatabase(): void
    {
        self::assertNull(json_decode($this->request(self::TOKEN, 'none')->getContent(), true)['database']);
    }

    private function request(?string $token, string $database = 'ok', string $path = '/_argus/status', ?string $setting = self::TOKEN): Response
    {
        if (null !== $setting) {
            $_ENV['ARGUS_TOKEN'] = $setting;
        }

        $request = Request::create($path);
        if (null !== $token) {
            $request->headers->set('X-Argus-Token', $token);
        }

        return (new TestKernel($database))->handle($request);
    }
}
