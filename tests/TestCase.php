<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Tests;

use DashaMail\Laravel\DashaMailServiceProvider;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase as Base;

abstract class TestCase extends Base
{
    protected function getPackageProviders($app): array
    {
        return [DashaMailServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('dashamail.key', 'offline-test');
        $app['config']->set('mail.default', 'dashamail');
        $app['config']->set('mail.mailers.dashamail', ['transport' => 'dashamail']);
        $app['config']->set('mail.from', ['address' => 'sender@example.org', 'name' => 'SDK']);
        $app['config']->set('cache.default', 'array');
        $app['config']->set('queue.default', 'sync');
        $app['config']->set('app.key', str_repeat('y', 32));
    }

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }
}
