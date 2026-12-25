<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Facades;

use DashaMail\Laravel\Contracts\Client;
use DashaMail\Laravel\DashaMailClient;
use DashaMail\Laravel\Testing\DashaMailFake;
use Illuminate\Support\Facades\Facade;

/** @mixin DashaMailClient */
final class DashaMail extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return DashaMailClient::class;
    }

    public static function fake(): DashaMailFake
    {
        $fake = new DashaMailFake;
        self::swap($fake);
        self::$app->instance(Client::class, $fake);

        return $fake;
    }
}
