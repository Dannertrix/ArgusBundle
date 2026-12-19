<?php

namespace Dannertrix\ArgusBundle\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class StatusTest extends TestCase
{
    private const TOKEN = 'a-long-token-of-the-test';

    public static function setUpBeforeClass(): void
    {
        // Without the debug mode, the kernel doesn't notice that the code has changed
        (new Filesystem())->remove(\dirname(__DIR__).'/var/cache');
    }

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
        self::assertSame('SQLite', $report['database-server']['name']);
        self::assertMatchesRegularExpression('/^3\.\d+/', $report['database-server']['version']);
        self::assertSame(['waiting' => 3, 'failed' => 2], $report['messages']);
        self::assertSame('placeholder', $report['settings']['secret']);
        self::assertNull($report['pending-migrations']);
        self::assertSame([
            ['name' => 'Backup', 'status' => 'warning', 'text' => 'vor 3 Tagen'],
            ['name' => 'Broken', 'status' => 'error', 'text' => 'Die Prüfung ist mit einem Fehler abgebrochen. Der Fehler steht im Log der Anwendung.'],
        ], $report['checks']);
        self::assertGreaterThan($report['disk']['free'], $report['disk']['total']);

        self::assertGreaterThan($report['server']['memory-available'], $report['server']['memory-total']);
        self::assertGreaterThanOrEqual($report['server']['cpu-busy'], $report['server']['cpu-total']);
        self::assertSame(\ini_get('memory_limit'), $report['php-settings']['ini']['memory_limit']);
        self::assertContains('json', $report['php-settings']['extensions']);

        $dev = array_column($report['packages-dev'], null, 'name');
        self::assertSame(['name', 'version', 'notification-url', 'direct'], array_keys($dev['phpunit/phpunit']));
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

    public function testProbe(): void
    {
        self::assertSame('Not found', $this->request(self::TOKEN, path: '/.env', isProbe: true)->getContent());
        // Without the token, the application answers
        self::assertNotSame('Not found', $this->request('wrong', path: '/.env', isProbe: true)->getContent());
        self::assertNotSame('Not found', $this->request(self::TOKEN, path: '/.env')->getContent());
    }

    public function testDatabaseIsDown(): void
    {
        $response = $this->request(self::TOKEN, 'down');

        self::assertSame(200, $response->getStatusCode());
        $report = json_decode($response->getContent(), true);
        self::assertFalse($report['database']);
        self::assertNull($report['database-server']);
        self::assertStringNotContainsString('secret-path', $response->getContent());
    }

    public function testWithoutDatabase(): void
    {
        self::assertNull(json_decode($this->request(self::TOKEN, 'none')->getContent(), true)['database']);
    }

    private function request(?string $token, string $database = 'ok', string $path = '/_argus/status', ?string $setting = self::TOKEN, bool $isProbe = false): Response
    {
        if (null !== $setting) {
            $_ENV['ARGUS_TOKEN'] = $setting;
        }

        $request = Request::create($path);
        if (null !== $token) {
            $request->headers->set('X-Argus-Token', $token);
        }

        if ($isProbe) {
            $request->headers->set('X-Argus-Probe', '1');
        }

        return (new TestKernel($database))->handle($request);
    }
}
