<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Webhooks\Jobs;

use DashaMail\Laravel\Webhooks\Processor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;

final class ProcessWebhook implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public array $backoff = [5, 15, 60];

    public function __construct(public readonly array $payload) {}

    public function handle(Processor $processor): void
    {
        $processor->handle($this->payload);
    }
}
