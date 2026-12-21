<?php

declare(strict_types=1);

namespace Paulmixxx\OutboundHttp;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Webmozart\Assert\Assert;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

final class OutboundHttpBundle extends AbstractBundle
{
    protected string $extensionAlias = 'paulmixxx_outbound_http';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('proxy')
                    ->info('Прокси для исходящих запросов: http://user:pass@host:port или socks5h://host:port, пусто — напрямую')
                    ->defaultValue('')
                ->end()
            ->end();
    }

    /** @param array<mixed> $config */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        Assert::string($config['proxy']);

        $services = $container->services();
        $services->set(StaticProxyProvider::class)
            ->arg('$proxy', $config['proxy']);
        $services->alias(ProxyProvider::class, StaticProxyProvider::class);
        $services->set(OutboundHttpClientFactory::class)
            ->arg('$provider', service(ProxyProvider::class));
    }
}
