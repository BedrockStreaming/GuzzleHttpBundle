<?php

declare(strict_types=1);

namespace M6Web\Bundle\GuzzleHttpBundle\DependencyInjection;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Class MiddlewarePass
 */
class MiddlewarePass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container)
    {
        $services = $container->findTaggedServiceIds('m6web_guzzlehttp.middleware');
        $middlewareArguments = [];

        foreach ($services as $serviceId => $tags) {
            foreach ($tags as $tagAttributes) {
                $this->registerMiddleware($container, $serviceId, $tagAttributes['client'], $middlewareArguments);
            }
        }

        foreach ($middlewareArguments as $clientId => $middlewares) {
            $clientDefinition = $container->getDefinition('m6web_guzzlehttp_'.$clientId);
            $clientDefinition->addArgument($middlewares);
        }
    }

    private function registerMiddleware(ContainerBuilder $container, string $serviceId, string $clientId, array &$middlewareArguments)
    {
        $middlewareDefinition = $container->getDefinition($serviceId);
        $middlewareDefinition->addMethodCall('push', [new Reference('m6web_guzzlehttp.guzzle.handlerstack.'.$clientId)]);

        if (!isset($middlewareArguments[$clientId])) {
            $middlewareArguments[$clientId] = [];
        }

        // A reference, not the definition: an inline definition is built once per client, and each instance would
        // push itself onto the handler stacks of all the clients it is tagged for.
        $middlewareArguments[$clientId][] = new Reference($serviceId);
    }
}
