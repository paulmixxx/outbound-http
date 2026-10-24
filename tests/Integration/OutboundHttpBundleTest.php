<?php

declare(strict_types=1);

namespace Paulmixxx\OutboundHttp\Tests\Integration;

use GuzzleHttp\Client;
use Paulmixxx\OutboundHttp\OutboundHttpClientFactory;
use Paulmixxx\OutboundHttp\Tests\Integration\Fixtures\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class OutboundHttpBundleTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    public function testProxyComesFromBundleConfig(): void
    {
        $factory = self::getContainer()->get('test.'.OutboundHttpClientFactory::class);
        self::assertInstanceOf(OutboundHttpClientFactory::class, $factory);

        $client = $factory->create('https://example.com', 5);
        self::assertInstanceOf(Client::class, $client);
        self::assertSame('socks5h://proxy.local:1080', $client->getConfig('proxy'));
    }
}
