<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Testing;

use DashaMail\Laravel\Api\Request;
use DashaMail\Laravel\Api\Response;
use DashaMail\Laravel\DashaMailClient;
use Illuminate\Http\Client\Factory;
use PHPUnit\Framework\Assert;
use Throwable;

final class DashaMailFake extends DashaMailClient
{
    private array $calls = [];

    private array $answers = [];

    public function __construct()
    {
        parent::__construct(new Factory, 'offline');
    }

    public function withKey(#[\SensitiveParameter] string $key): static
    {
        return $this;
    }

    public function respond(string $operation, Response|Throwable $response): self
    {
        $this->answers[$operation][] = $response;

        return $this;
    }

    public function failNextWith(Throwable $error): self
    {
        return $this->respond('send-message', $error);
    }

    public function invoke(string $operation, array $path = [], array $params = []): Response
    {
        Request::make($operation, $path, $params);
        $this->calls[] = compact('operation', 'path', 'params');
        if (! empty($this->answers[$operation])) {
            $reply = array_shift($this->answers[$operation]);
            if ($reply instanceof Throwable) {
                throw $reply;
            }

            $response = $reply;
        } else {
            $response = $operation === 'send-message'
                ? new Response(['transaction_id' => 'fake-'.count($this->calls)], 201)
                : new Response([]);
        }
        if ($operation === 'send-message') {
            $response->transactionId();
        }

        return $response;
    }

    protected function execute(Request $request, ?array $file = null, string $upload = 'file'): Response
    {
        if ($file !== null) {
            $this->calls[] = ['operation' => $request->operation, 'path' => [], 'params' => ['filename' => $file[0]]];
            $answer = ! empty($this->answers[$request->operation]) ? array_shift($this->answers[$request->operation]) : new Response([]);
            if ($answer instanceof Throwable) {
                throw $answer;
            }

            return $answer;
        }
        throw new \LogicException('Unexpected HTTP operation in fake.');
    }

    public function records(?string $operation = null): array
    {
        return array_values(array_filter($this->calls, static fn ($item) => $operation === null || $item['operation'] === $operation));
    }

    public function sent(?callable $filter = null): array
    {
        return array_values(array_filter(array_column($this->records('send-message'), 'params'), $filter ?? static fn () => true));
    }

    public function assertSent(?callable $filter = null): void
    {
        self::verify($this->sent($filter) !== [], 'No matching DashaMail submission.');
    }

    private static function verify(bool $passed, string $reason): void
    {
        if (class_exists(Assert::class)) {
            Assert::assertTrue($passed, $reason);
        } elseif (! $passed) {
            throw new \RuntimeException($reason);
        }
    }

    public function assertSentTo(string $address): void
    {
        $this->assertSent(static function ($fields) use ($address) {
            foreach (str_getcsv($fields['to'], ',', '"', '') as $recipient) {
                if (preg_match('/<([^<>]+)>\s*$/D', $recipient, $parts)) {
                    $recipient = $parts[1];
                }
                if (strcasecmp(trim($recipient), $address) === 0) {
                    return true;
                }
            }

            return false;
        });
    }

    public function assertSentCount(int $count): void
    {
        $actual = count($this->sent());
        self::verify($actual === $count, "Expected {$count} submissions, got {$actual}.");
    }

    public function assertNothingSent(): void
    {
        $this->assertSentCount(0);
    }

    public function assertNotSent(callable $filter): void
    {
        self::verify($this->sent($filter) === [], 'Unexpected DashaMail submission.');
    }
}
