<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustHosts as Middleware;

class TrustHosts extends Middleware
{
    /** @return list<string> */
    public function hosts(): array
    {
        $host = parse_url(config('app.url'), PHP_URL_HOST);

        return ['^'.preg_quote(strtolower($host ?: 'localhost'), '/').'$'];
    }
}
