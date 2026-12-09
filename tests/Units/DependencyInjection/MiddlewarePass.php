<?php

declare(strict_types=1);

namespace M6Web\Bundle\GuzzleHttpBundle\tests\Units\DependencyInjection;

use GuzzleHttp\HandlerStack;
use M6Web\Bundle\GuzzleHttpBundle\DependencyInjection\M6WebGuzzleHttpExtension;
use M6Web\Bundle\GuzzleHttpBundle\DependencyInjection\MiddlewarePass as TestedClass;
use M6Web\Bundle\GuzzleHttpBundle\Middleware\MiddlewareInterface;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;

class MiddlewarePass extends \atoum
{
    public function testMiddlewareTaggedForSeveralClientsIsPushedOncePerHandlerStack()
    {
        CountingMiddleware::$instances = 0;

        $container = $this->getContainer();
        $container
            ->register('test.middleware', CountingMiddleware::class)
            ->setPublic(true)
            ->addTag('m6web_guzzlehttp.middleware', ['client' => 'first'])
            ->addTag('m6web_guzzlehttp.middleware', ['client' => 'second']);
        $container->compile();

        $this
            ->if($first = $container->get('m6web_guzzlehttp_first'))
            ->and($second = $container->get('m6web_guzzlehttp_second'))
            ->then
                // HandlerStack::__toString() lists each middleware twice (request and response side)
                ->integer(substr_count((string) $first->getConfig('handler'), "Name: 'counting'"))
                    ->isEqualTo(2)
                ->integer(substr_count((string) $second->getConfig('handler'), "Name: 'counting'"))
                    ->isEqualTo(2)
                ->integer(CountingMiddleware::$instances)
                    ->isEqualTo(1)
                ->object($container->get('test.middleware'))
                    ->isInstanceOf(CountingMiddleware::class)
                ->integer(CountingMiddleware::$instances)
                    ->isEqualTo(1)
        ;
    }

    private function getContainer(): ContainerBuilder
    {
        $container = new ContainerBuilder(new ParameterBag(['kernel.debug' => false]));
        $container->set('event_dispatcher', new \mock\Symfony\Component\EventDispatcher\EventDispatcherInterface());
        $container->registerExtension(new M6WebGuzzleHttpExtension());
        $container->addCompilerPass(new TestedClass());

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__.'/../../Fixtures/'));
        $loader->load('middleware-config.yml');

        return $container;
    }
}

class CountingMiddleware implements MiddlewareInterface
{
    public static int $instances = 0;

    public function __construct()
    {
        self::$instances++;
    }

    public function push(HandlerStack $stack)
    {
        $stack->push(static fn (callable $handler): callable => $handler, 'counting');

        return $stack;
    }
}
