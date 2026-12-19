<?php

namespace Dannertrix\ArgusBundle\Tests;

use Dannertrix\ArgusBundle\ArgusBundle;
use Doctrine\DBAL\DriverManager;
use Doctrine\Persistence\ConnectionRegistry;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class TestKernel extends Kernel implements ConnectionRegistry
{
    use MicroKernelTrait;

    public function __construct(private readonly string $database)
    {
        parent::__construct('test_'.$database, false);
    }

    public function registerBundles(): iterable
    {
        return [new FrameworkBundle(), new ArgusBundle()];
    }

    public function getProjectDir(): string
    {
        return \dirname(__DIR__);
    }

    public function getDefaultConnectionName(): string
    {
        return 'default';
    }

    public function getConnection(?string $name = null): object
    {
        return DriverManager::getConnection(['driver' => 'pdo_sqlite'] + ('ok' === $this->database ? ['memory' => true] : ['path' => '/missing/secret-path/data.db']));
    }

    public function getConnections(): array
    {
        return ['default' => $this->getConnection()];
    }

    public function getConnectionNames(): array
    {
        return ['default' => 'default'];
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['secret' => 'test', 'test' => true, 'http_method_override' => false]);
        if ('none' !== $this->database) {
            $container->services()->alias('doctrine', 'kernel');
        }
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
    }
}
