<?php

namespace Dannertrix\ArgusBundle;

use Symfony\Component\DependencyInjection\Argument\IteratorArgument;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Only the tags tell which transports are for failed messages.
 *
 * @internal
 */
final class MessagesPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $receivers = $failureTransports = [];
        foreach ($container->findTaggedServiceIds('messenger.receiver') as $id => $tags) {
            $receivers[$id] = new Reference($id);
            if (array_filter($tags, static fn (array $tag) => $tag['is_failure_transport'] ?? false)) {
                $failureTransports[] = $id;
            }
        }

        $container->getDefinition('argus.messages')
            ->setArgument(0, new IteratorArgument($receivers))
            ->setArgument(1, $failureTransports);
    }
}
