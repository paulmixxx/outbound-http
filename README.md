# paulmixxx/outbound-http

HTTP-клиенты (Guzzle) для запросов во внешние сервисы с единым исходящим прокси. Нужен, когда у сервера или контейнеров нет прямого выхода в интернет, или трафик к внешним API должен идти через определённый адрес.

## Установка

```json
{
    "repositories": [{"type": "vcs", "url": "git@github.com:paulmixxx/outbound-http.git"}],
    "require": {"paulmixxx/outbound-http": "^0.1"}
}
```

```php
// config/bundles.php
Paulmixxx\OutboundHttp\OutboundHttpBundle::class => ['all' => true],
```

```yaml
# config/packages/paulmixxx_outbound_http.yaml
paulmixxx_outbound_http:
    proxy: '%env(OUTBOUND_HTTP_PROXY)%' # http://user:pass@host:port, socks5h://host:port; пусто — напрямую
```

## Использование

Клиенты для внешних сервисов создаются только через фабрику, а не `new Client()` — тогда прокси применяется ко всем:

```php
final readonly class TelegramBotApi
{
    private ClientInterface $http;

    public function __construct(OutboundHttpClientFactory $httpClients)
    {
        $this->http = $httpClients->create('https://api.telegram.org/', timeoutSeconds: 10, httpErrors: false);
    }
}
```

`httpErrors: false` — ответы 4xx/5xx возвращаются, а не бросают исключение. Неверный формат прокси падает уже при создании фабрики, а не на первом запросе.

Четвёртый аргумент `options` принимает дополнительные настройки Guzzle: `connect_timeout`,
`headers`, `decode_content` и `proxy`. Например:

```php
$httpClients->create('', 30, options: ['connect_timeout' => 10, 'headers' => ['User-Agent' => 'MyApp']]);
```

`baseUri`, `timeoutSeconds`, `httpErrors` и непустой прокси фабрики имеют приоритет над `options`.

## Разработка

```bash
make install   # composer install в контейнере
make check     # composer validate, php-cs-fixer, phpstan (level 9), rector, phpunit
```

## Выбор прокси для каждого запроса

Чтобы выбирать адрес в приложении, реализуйте `Paulmixxx\OutboundHttp\ProxyProvider`
и зарегистрируйте реализацию в Symfony:

```yaml
services:
    Paulmixxx\OutboundHttp\ProxyProvider: '@App\Http\RotatingProxyProvider'
```

Метод `proxyFor(RequestInterface $request): ?string` получает исходящий PSR-7 запрос.
Верните URI прокси или `null` для прямого соединения. Без переопределения сервис
`StaticProxyProvider` использует прежнюю настройку `paulmixxx_outbound_http.proxy`.
