<?php

declare(strict_types=1);

namespace Paulmixxx\OutboundHttp;

use Psr\Http\Message\RequestInterface;
use Webmozart\Assert\Assert;

final readonly class StaticProxyProvider implements ProxyProvider
{
    public function __construct(#[\SensitiveParameter] public string $proxy = '')
    {
        if ('' !== $proxy) {
            Assert::regex($proxy, '~^(https?|socks5h?)://[^/]+~', 'Прокси должен быть вида http://host:port или socks5://host:port');
        }
    }

    #[\Override]
    public function proxyFor(RequestInterface $request): ?string
    {
        return '' === $this->proxy ? null : $this->proxy;
    }
}
