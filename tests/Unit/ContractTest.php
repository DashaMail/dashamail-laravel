<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Tests\Unit;

use DashaMail\Laravel\DashaMailClient;
use DashaMail\Laravel\Exceptions\ApiException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/** Independently reads the pinned contract without using the generated request map. */
final class ContractTest extends TestCase
{
    public static function operations(): iterable
    {
        $spec = json_decode(file_get_contents(__DIR__.'/../../spec/operations.json'), true, flags: JSON_THROW_ON_ERROR);
        foreach ($spec['operations'] as $operation) {
            yield $operation['id'] => [$operation];
        }
    }

    private function exercise(array $op, bool $reject): void
    {
        $factory = new Factory;
        $factory->preventStrayRequests();
        $method = lcfirst(str_replace(' ', '', ucwords(str_replace('-', ' ', $op['id']))));
        $reflection = new ReflectionMethod(DashaMailClient::class, $method);
        $args = [];
        $path = $op['path'];
        $query = $body = $fields = [];
        foreach ($op['ids'] as $field) {
            $id = match ($field) {
                'email' => 'go+qa@example.org',
                'transaction_id' => 'tx/A+B ?#',
                default => 42,
            };
            $args[] = $id;
            $path = str_replace('{'.$field.'}', rawurlencode((string) $id), $path);
            if ($op['id'] !== 'check-message' && in_array($field, $op['body'], true)) {
                $body[$field] = $id;
            }
            if (in_array($field, $op['query'], true) || $op['id'] === 'check-message') {
                $query[$field] = (string) $id;
            }
        }
        foreach ($op['query'] as $k) {
            if ($k !== 'response' && ! isset($query[$k])) {
                $query[$k] = in_array($k, $op['flags'], true) || in_array($k, $op['switches'], true) ? '1' : '7';
                $fields[$k] = $query[$k];
            }
        }
        foreach ($op['body'] as $k) {
            if ($op['id'] === 'check-message') {
                continue;
            }
            if (str_contains($k, '…')) {
                $fields['merge_7'] = $body['merge_7'] = 'Тест';
            } elseif (! isset($body[$k])) {
                $body[$k] = $fields[$k] = in_array($k, $op['flags'], true) || in_array($k, $op['switches'], true) ? 1 : '7';
            }
        }
        if ($reflection->getNumberOfParameters() > count($args)) {
            $args[] = $fields;
        }
        $calls = 0;
        $factory->fake(function (Request $r) use (&$calls, $path, $query, $body, $op, $reject) {
            $calls++;
            self::assertTrue($r->hasHeader('Authorization', 'Bearer offline-key'));
            self::assertSame($op['verb'], $r->method());
            self::assertSame('https://api.dashamail.com/v2'.$path, explode('?', $r->url())[0]);
            parse_str(parse_url($r->url(), PHP_URL_QUERY) ?? '', $got);
            self::assertEqualsCanonicalizing(array_keys($query), array_keys($got));
            foreach ($query as $k => $v) {
                self::assertSame($v, $got[$k]);
            }
            if ($op['body'] !== [] && $op['id'] !== 'check-message') {
                self::assertTrue($r->isJson());
                self::assertEquals($body, json_decode($r->body(), true, flags: JSON_THROW_ON_ERROR));
            } else {
                self::assertSame('', $r->body());
            }
            if ($reject) {
                return Factory::response(['error' => ['code' => 71, 'message' => 'limit']], 429, ['Retry-After' => '17']);
            }
            if ($op['status'] === 204) {
                return Factory::response(null, 204);
            }

            return Factory::response(['response' => ['msg' => ['err_code' => 0], 'data' => ['transaction_id' => 'ok', 'marker' => $op['id']]]], $op['status']);
        });
        try {
            $result = (new DashaMailClient($factory, 'offline-key'))->{$method}(...$args);
            self::assertFalse($reject);
            self::assertSame($op['status'], $result->status);
            self::assertSame($op['status'] === 204 ? null : $op['id'], $result->data['marker'] ?? null);
        } catch (ApiException $error) {
            self::assertTrue($reject);
            self::assertSame(429, $error->status);
            self::assertSame(71, $error->apiCode);
            self::assertSame(17, $error->retryAfter);
        }
        self::assertSame(1, $calls);
    }

    #[DataProvider('operations')]
    public function test_success(array $op): void
    {
        $this->exercise($op, false);
    }

    #[DataProvider('operations')]
    public function test_rejection(array $op): void
    {
        $this->exercise($op, true);
    }
}
