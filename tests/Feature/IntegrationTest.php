<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Tests\Feature;

use DashaMail\Laravel\DashaMailClient;
use DashaMail\Laravel\Facades\DashaMail;
use DashaMail\Laravel\Tests\TestCase;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

final class QueuedLetter extends Mailable
{
    public function build(): self
    {
        return $this->subject('Queue')->html('<b>OK</b>');
    }
}

final class IntegrationTest extends TestCase
{
    public function test_queued_mailable_resolves_the_client_only_on_handling(): void
    {
        Queue::fake();
        $fake = DashaMail::fake();
        Mail::to('reader@example.org', 'Reader, QA')->queue(new QueuedLetter);
        $fake->assertNothingSent();
        Queue::assertPushed(SendQueuedMailable::class, function ($job) {
            $wire = serialize($job);
            self::assertStringNotContainsString('offline-test', $wire);
            app()->call([unserialize($wire), 'handle']);

            return true;
        });
        $fake->assertSentCount(1);
        $fake->assertSentTo('READER@example.org');
        $fake->assertNotSent(fn ($params) => isset($params['bcc']));
    }

    public function test_explicit_mailer_credentials_and_warm_transport(): void
    {
        config(['mail.mailers.secondary' => ['transport' => 'dashamail', 'key' => 'second-fixture']]);
        $mailer = Mail::mailer('secondary');
        $this->assertNotSame(app(DashaMailClient::class), $mailer->getSymfonyTransport()->client());
        $fake = DashaMail::fake();
        $mailer->raw('Body', fn ($msg) => $msg->to('secondary@example.org'));
        $fake->assertSentTo('secondary@example.org');
    }

    public function test_webhook_route_is_opt_in(): void
    {
        self::assertFalse(app('router')->has('dashamail.webhook'));
    }
}
