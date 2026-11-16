<?php

declare(strict_types=1);

namespace Paulmixxx\OutboundHttp;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use Webmozart\Assert\Assert;

/**
 * Клиенты для запросов во внешние сервисы. Если задан прокси, все они идут через него:
 * например, когда у контейнеров нет прямого выхода в интернет.
 *
 * @phpstan-type ClientOptions array{connect_timeout?: int|float, decode_content?: bool, headers?: array<string, string>, proxy?: string, timeout?: int|float, base_uri?: string, http_errors?: bool}
 */
final readonly class OutboundHttpClientFactory
{
    public function __construct(
        #[\SensitiveParameter]
        private string $proxy = '',
    ) {
        if ('' !== $proxy) {
            Assert::regex($proxy, '~^(https?|socks5h?)://[^/]+~', 'Прокси должен быть вида http://host:port или socks5://host:port');
        }
    }

    /**
     * @param bool          $httpErrors false — ответы 4xx/5xx возвращаются, а не бросают исключение
     * @param ClientOptions $options    Дополнительные настройки Guzzle; явные аргументы и прокси фабрики имеют приоритет
     */
    public function create(string $baseUri, int $timeoutSeconds, bool $httpErrors = true, array $options = []): ClientInterface
    {
        $options = [...$options, 'base_uri' => $baseUri, 'timeout' => $timeoutSeconds, 'http_errors' => $httpErrors];
        if ('' !== $this->proxy) {
            $options['proxy'] = $this->proxy;
        }

        return new Client($options);
    }
}
