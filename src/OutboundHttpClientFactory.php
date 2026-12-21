<?php

declare(strict_types=1);

namespace Paulmixxx\OutboundHttp;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\HandlerStack;
use Psr\Http\Message\RequestInterface;

/**
 * Клиенты для запросов во внешние сервисы. Если задан прокси, все они идут через него:
 * например, когда у контейнеров нет прямого выхода в интернет.
 *
 * @phpstan-type ClientOptions array{connect_timeout?: int|float, decode_content?: bool, headers?: array<string, string>, proxy?: string, timeout?: int|float, base_uri?: string, http_errors?: bool, handler?: callable}
 */
final readonly class OutboundHttpClientFactory
{
    private ProxyProvider $provider;

    public function __construct(#[\SensitiveParameter] string $proxy = '', ?ProxyProvider $provider = null)
    {
        $this->provider = $provider ?? new StaticProxyProvider($proxy);
    }

    /**
     * @param bool          $httpErrors false — ответы 4xx/5xx возвращаются, а не бросают исключение
     * @param ClientOptions $options    Дополнительные настройки Guzzle; явные аргументы и прокси фабрики имеют приоритет
     */
    public function create(string $baseUri, int $timeoutSeconds, bool $httpErrors = true, array $options = []): ClientInterface
    {
        $options = [...$options, 'base_uri' => $baseUri, 'timeout' => $timeoutSeconds, 'http_errors' => $httpErrors];
        if ($this->provider instanceof StaticProxyProvider) {
            if ('' !== $this->provider->proxy) {
                $options['proxy'] = $this->provider->proxy;
            }
        } else {
            $handler = $options['handler'] ?? null;
            $stack = $handler instanceof HandlerStack ? clone $handler : HandlerStack::create($handler);
            $stack->push(fn (callable $next): callable => function (RequestInterface $request, array $options) use ($next) {
                $options['proxy'] = $this->provider->proxyFor($request) ?? '';

                return $next($request, $options);
            });
            $options['handler'] = $stack;
        }

        return new Client($options);
    }
}
