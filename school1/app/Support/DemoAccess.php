<?php

namespace App\Support;

use Illuminate\Http\Request;

class DemoAccess
{
    public const DOMAIN = 'demo.meridian.invalid';

    private const LOOPBACK = ['localhost', '127.0.0.1', '::1', '[::1]'];

    public static function enabled(): bool
    {
        return app()->environment('local')
            && config('meridian.demo_enabled') === true
            && in_array(parse_url(config('app.url'), PHP_URL_HOST), self::LOOPBACK, true);
    }

    public static function canAuthenticate(Request $request): bool
    {
        return self::enabled()
            && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
            && in_array($request->getHost(), self::LOOPBACK, true);
    }
}
