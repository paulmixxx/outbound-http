<?php

declare(strict_types=1);

namespace Paulmixxx\OutboundHttp\Tests\Integration\Fixtures;

use Paulmixxx\OutboundHttp\OutboundHttpBundle;
use Paulmixxx\OutboundHttp\OutboundHttpClientFactory;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new OutboundHttpBundle();
    }

    public function getProjectDir(): string
    {
        return \dirname(__DIR__, 3);
    }

    public function getCacheDir(): string
    {
        return $this->getProjectDir().'/var/cache/'.$this->environment;
    }

    public function getLogDir(): string
    {
        return $this->getProjectDir().'/var/log';
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['test' => true, 'http_method_override' => false]);
        $container->extension('paulmixxx_outbound_http', ['proxy' => 'socks5h://proxy.local:1080']);

        // Неиспользуемые приватные сервисы вырезаются при компиляции — открываем фабрику тестам
        $container->services()->alias('test.'.OutboundHttpClientFactory::class, OutboundHttpClientFactory::class)->public();
    }
}
