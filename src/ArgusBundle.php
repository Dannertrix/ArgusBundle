<?php

namespace Dannertrix\ArgusBundle;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\env;
use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service_closure;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;

final class ArgusBundle extends AbstractBundle
{
    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new MessagesPass());
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $builder->registerForAutoconfiguration(CheckInterface::class)->addTag('argus.check');

        $container->services()
            ->set('argus.installed_packages', InstalledPackages::class)
                ->args([param('kernel.project_dir')])
            ->set('argus.database', Database::class)
                ->args([
                    service('doctrine')->nullOnInvalid(),
                    service('doctrine.migrations.dependency_factory')->nullOnInvalid(),
                    service('logger')->nullOnInvalid(),
                ])
            ->set('argus.messages', Messages::class)
                // MessagesPass sets the transports
                ->args([[], [], service('argus.database'), service('logger')->nullOnInvalid()])
            ->set('argus.settings', Settings::class)
                ->args([service('parameter_bag')])
            ->set('argus.checks', Checks::class)
                ->args([tagged_iterator('argus.check'), service('logger')->nullOnInvalid()])
            ->set('argus.server', Server::class)
            ->set('argus.php_settings', PhpSettings::class)
            ->set('argus.status_report', StatusReport::class)
                ->args([
                    service('argus.installed_packages'),
                    service('argus.database'),
                    service('argus.messages'),
                    service('argus.settings'),
                    service('argus.checks'),
                    service('argus.server'),
                    service('argus.php_settings'),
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
