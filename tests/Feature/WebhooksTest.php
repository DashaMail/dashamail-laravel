<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Tests\Feature;

use DashaMail\Laravel\Tests\TestCase;
use DashaMail\Laravel\Webhooks\Events\MessageDelivered;
use DashaMail\Laravel\Webhooks\Events\WebhookReceived;
use DashaMail\Laravel\Webhooks\Jobs\ProcessWebhook;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

final class WebhooksTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('dashamail.webhooks', ['enabled' => true, 'path' => 'hooks/dm', 'key' => 'fixture-key', 'previous_key' => 'old-key']);
    }

    private function fields(string $key = 'fixture-key'): array
    {
        return ['event' => 'delivered', 'email' => 'client@example.org', 'message_id' => 'receipt-1', 'event_time' => '2026-03-01 11:15:00', 'secret' => md5('client@example.org'.'receipt-1'.$key), 'custom_vars' => '{"test":1}'];
    }

    public function test_validation_and_deduplication(): void
    {
        Event::fake([WebhookReceived::class, MessageDelivered::class]);
        $this->post('/hooks/dm', $this->fields())->assertOk();
        $this->postJson('/hooks/dm', $this->fields('old-key'))->assertOk();
        Event::assertDispatchedTimes(WebhookReceived::class, 1);
        Event::assertDispatchedTimes(MessageDelivered::class, 1);
        Event::assertDispatched(MessageDelivered::class, fn ($e) => $e->payload['custom_vars']['test'] === 1 && ! isset($e->payload['secret']));
    }

    public function test_bad_secret_and_disabled_config(): void
    {
        Event::fake([WebhookReceived::class]);
        $this->postJson('/hooks/dm', $this->fields('wrong'))->assertUnauthorized();
        $this->post('/hooks/dm', array_replace($this->fields(), ['email' => ['a']]))->assertUnauthorized();
        $this->postJson('/hooks/dm', array_replace($this->fields(), ['event' => '../../']))->assertStatus(422);
        config(['dashamail.webhooks.key' => '']);
        $this->post('/hooks/dm', $this->fields())->assertStatus(503);
        Event::assertNotDispatched(WebhookReceived::class);
    }

    public function test_queue_contains_no_signing_material(): void
    {
        Queue::fake();
        config(['dashamail.webhooks.queue' => 'transactional']);
        $this->post('/hooks/dm', $this->fields())->assertStatus(202);
        Queue::assertPushedOn('transactional', ProcessWebhook::class, fn ($job) => ! isset($job->payload['secret']));
    }

    public function test_failed_listener_can_be_retried(): void
    {
        $runs = 0;
        Event::listen(MessageDelivered::class, static function () use (&$runs) {
            if (++$runs === 1) {
                throw new \RuntimeException('Temporary processing failure.');
            }
        });
        $this->postJson('/hooks/dm', $this->fields())->assertStatus(500);
        $this->postJson('/hooks/dm', $this->fields())->assertOk();
        $this->postJson('/hooks/dm', $this->fields())->assertOk();
        self::assertSame(2, $runs);
    }

    public function test_body_size_and_invalid_fields(): void
    {
        Event::fake([WebhookReceived::class]);
        $this->postJson('/hooks/dm', array_replace($this->fields(), ['code' => ['x']]))->assertStatus(422);
        $this->postJson('/hooks/dm', array_replace($this->fields(), ['custom_vars' => '{']))->assertStatus(422);
        config(['dashamail.webhooks.max_bytes' => 10]);
        $this->postJson('/hooks/dm', $this->fields())->assertStatus(413);
        Event::assertNotDispatched(WebhookReceived::class);
    }
}
