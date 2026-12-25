<?php

declare(strict_types=1);

namespace DashaMail\Laravel;

use DashaMail\Laravel\Contracts\Client;
use DashaMail\Laravel\Mail\DashaMailTransport;
use DashaMail\Laravel\Testing\DashaMailFake;
use DashaMail\Laravel\Webhooks\Processor;
use DashaMail\Laravel\Webhooks\WebhookController;
use Illuminate\Contracts\Cache\Factory as Cache;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\CachesRoutes;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Mail\MailManager;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

final class DashaMailServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/dashamail.php', 'dashamail');
        $this->app->singleton(DashaMailClient::class, static fn (Container $app) => self::client($app, []));
        $this->app->alias(DashaMailClient::class, Client::class);
        $this->app->singleton(Processor::class, static function (Container $app) {
            $cfg = $app['config']->get('dashamail.webhooks', []);

            return new Processor($app->make(Cache::class), $app->make(Dispatcher::class), $cfg['store'] ?? null, (int) ($cfg['ttl'] ?? 86400));
        });
    }

    private static function client(Container $app, #[\SensitiveParameter] array $options): DashaMailClient
    {
        $opts = array_replace($app['config']->get('dashamail', []), $options);

        return new DashaMailClient($app->make(HttpFactory::class), (string) ($opts['key'] ?? ''),
            (int) ($opts['timeout'] ?? 30), (int) ($opts['connect_timeout'] ?? 8), (int) ($opts['read_retries'] ?? 0));
    }

    public function boot(): void
    {
        $app = $this->app;
        $this->callAfterResolving('mail.manager', static function (MailManager $manager) use ($app) {
            $manager->extend('dashamail', static function (#[\SensitiveParameter] array $options) use ($app) {
                $protectedOptions = new \SensitiveParameterValue($options);

                return new DashaMailTransport(static function () use ($app, $protectedOptions) {
                    $options = $protectedOptions->getValue();
                    $main = $app->make(Client::class);
                    if ($main instanceof DashaMailFake || array_intersect_key($options, array_flip(['key', 'timeout', 'connect_timeout', 'read_retries'])) === []) {
                        return $main;
                    }

                    return self::client($app, $options);
                });
            });
        });
        if ($app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/dashamail.php' => $app->configPath('dashamail.php')], 'dashamail-config');
        }
        $cfg = $app['config']->get('dashamail.webhooks', []);
        if (empty($cfg['enabled']) || ($app instanceof CachesRoutes && $app->routesAreCached())) {
            return;
        }
        $path = trim((string) ($cfg['path'] ?? ''), '/');
        if ($path === '' || ! preg_match('~^[a-zA-Z0-9/_-]+$~D', $path)) {
            throw new \InvalidArgumentException('DashaMail webhook must use a fixed, non-empty route.');
        }
        $app->make(Router::class)->post($path, WebhookController::class)
            ->middleware($cfg['middleware'] ?? [])->name('dashamail.webhook');
    }
}
