<?php

declare(strict_types=1);

namespace Paulmixxx\OutboundHttp;

use Psr\Http\Message\RequestInterface;

interface ProxyProvider
{
    /** Return a proxy URI, or null for a direct connection. */
    public function proxyFor(RequestInterface $request): ?string;
}
