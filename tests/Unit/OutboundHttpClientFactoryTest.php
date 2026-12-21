<?php

declare(strict_types=1);

namespace Paulmixxx\OutboundHttp\Tests\Unit;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Paulmixxx\OutboundHttp\OutboundHttpClientFactory;
use Paulmixxx\OutboundHttp\ProxyProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\UriInterface;

final class OutboundHttpClientFactoryTest extends TestCase
{
    public function testPreservesTransportOptionsAndConfiguredProxy(): void
    {
        $client = new OutboundHttpClientFactory('socks5h://proxy:1080')->create('https://example.com/', 30, options: [
            'connect_timeout' => 10,
            'decode_content' => true,
            'headers' => ['User-Agent' => 'test-agent', 'Accept-Language' => 'ru-RU'],
            'proxy' => 'http://other-proxy:3128',
            'timeout' => 99,
        ]);

        self::assertInstanceOf(Client::class, $client);
        self::assertSame(10, $client->getConfig('connect_timeout'));
        self::assertTrue($client->getConfig('decode_content'));
        self::assertSame(['User-Agent' => 'test-agent', 'Accept-Language' => 'ru-RU'], $client->getConfig('headers'));
        self::assertSame('socks5h://proxy:1080', $client->getConfig('proxy'));
        self::assertSame(30, $client->getConfig('timeout'));
    }

    public function testUsesConfiguredProxy(): void
    {
        $client = new OutboundHttpClientFactory('socks5h://proxy:1080')->create('https://api.example.com/', 5, httpErrors: false);

        self::assertInstanceOf(Client::class, $client);
        self::assertSame('socks5h://proxy:1080', $client->getConfig('proxy'));
        self::assertSame(5, $client->getConfig('timeout'));
        self::assertFalse($client->getConfig('http_errors'));
        $baseUri = $client->getConfig('base_uri');
        self::assertInstanceOf(UriInterface::class, $baseUri);
        self::assertSame('https://api.example.com/', (string) $baseUri);
    }

    public function testWithoutProxyGoesDirect(): void
    {
        $client = new OutboundHttpClientFactory()->create('https://api.example.com/', 5);

        self::assertInstanceOf(Client::class, $client);
        self::assertTrue($client->getConfig('http_errors'));
        self::assertNotSame('socks5h://proxy:1080', $client->getConfig('proxy'));
    }

    public function testChoosesProxyForEachRequest(): void
    {
        $provider = $this->createMock(ProxyProvider::class);
        $provider->expects(self::exactly(3))->method('proxyFor')
            ->willReturnCallback(static fn (RequestInterface $request): ?string => match ($request->getUri()->getPath()) {
                '/one' => 'http://first:3128',
                '/two' => 'http://second:3128',
                default => null,
            });
        $transport = new MockHandler([new Response(), new Response(), new Response()]);
        $client = new OutboundHttpClientFactory(provider: $provider)->create('https://example.com/', 5, options: ['handler' => $transport]);

        foreach (['one' => 'http://first:3128', 'two' => 'http://second:3128', 'direct' => ''] as $path => $expected) {
            $client->request('GET', $path);
            self::assertSame($expected, $transport->getLastOptions()['proxy']);
        }
    }

    /** @return iterable<string, array{string}> */
    public static function invalidProxies(): iterable
    {
        yield 'без схемы' => ['proxy:3128'];
        yield 'неизвестная схема' => ['ftp://proxy:21'];
        yield 'без хоста' => ['http://'];
    }

    #[DataProvider('invalidProxies')]
    public function testRejectsInvalidProxy(string $proxy): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new OutboundHttpClientFactory($proxy);
    }
}
