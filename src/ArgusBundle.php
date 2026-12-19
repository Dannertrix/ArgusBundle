<?php

namespace Dannertrix\ArgusBundle;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\env;
use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service_closure;

final class ArgusBundle extends AbstractBundle
{
    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->services()
            ->set('argus.installed_packages', InstalledPackages::class)
            ->set('argus.status_report', StatusReport::class)
                ->args([
                    service('argus.installed_packages'),
                    service('doctrine')->nullOnInvalid(),
                    service('logger')->nullOnInvalid(),
                    param('kernel.environment'),
                    param('kernel.debug'),
                    param('kernel.project_dir'),
                ])
            ->set('argus.status_listener', StatusListener::class)
                ->args([service_closure('argus.status_report'), env('ARGUS_TOKEN')->default('')])
                // Before the router (32) and the firewall (8), so that the application needs no route and no access rule
                ->tag('kernel.event_listener', ['event' => 'kernel.request', 'priority' => 48])
        ;
    }
}
