<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Webhooks\Events;

class WebhookReceived
{
    /** The provider signature covers only the email address and message ID. */
    public function __construct(
        public readonly string $event,
        public readonly string $email,
        public readonly string $messageId,
        public readonly array $payload,
        public readonly string $eventId,
    ) {}
}
