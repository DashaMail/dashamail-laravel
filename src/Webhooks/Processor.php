<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Webhooks;

use DashaMail\Laravel\Webhooks\Events as Event;
use Illuminate\Contracts\Cache\Factory;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Events\Dispatcher;

final class Processor
{
    public const TYPES = [
        'sent' => Event\MessageSent::class,
        'delivered' => Event\MessageDelivered::class,
        'dropped' => Event\MessageDropped::class,
        'opened' => Event\MessageOpened::class,
        'clicked' => Event\LinkClicked::class,
        'bounced' => Event\MessageBounced::class,
        'complained' => Event\SpamComplaintReceived::class,
        'unsubscribed' => Event\SubscriptionChanged::class,
    ];

    public function __construct(
        private readonly Factory $cache,
        private readonly Dispatcher $events,
        private readonly ?string $store,
        private readonly int $ttl,
    ) {}

    public function handle(array $fields): bool
    {
        $event = $fields['event'];
        $key = hash('sha256', json_encode([$event, $fields['email'], $fields['message_id'],
            $fields['event_time'], $fields['url'] ?? '', $fields['code'] ?? ''], JSON_THROW_ON_ERROR));
        $cache = $this->cache->store($this->store);
        $marker = 'dashamail:event:'.$key;
        $store = $cache->getStore();
        if (! $store instanceof LockProvider) {
            throw new \RuntimeException('DashaMail webhooks require a cache with atomic locks.');
        }
        $lock = $store->lock($marker.':busy', 120);
        if (! $lock->get()) {
            throw new \RuntimeException('DashaMail event is already being processed.');
        }
        try {
            if ($cache->has($marker)) {
                return false;
            }
            $args = [$event, $fields['email'], $fields['message_id'], $fields, $key];
            $this->events->dispatch(new Event\WebhookReceived(...$args));
            if (isset(self::TYPES[$event])) {
                $class = self::TYPES[$event];
                $this->events->dispatch(new $class(...$args));
            }
            if (! $cache->put($marker, 1, max(1, $this->ttl))) {
                throw new \RuntimeException('DashaMail could not store event receipt.');
            }

            return true;
        } finally {
            $lock->release();
        }
    }
}
