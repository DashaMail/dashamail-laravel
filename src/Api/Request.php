<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Api;

use InvalidArgumentException;

final readonly class Request
{
    private function __construct(
        public string $operation, public string $method, public string $path,
        public array $query, public ?array $body, public bool $empty,
    ) {}

    public static function make(string $operation, array $ids, array $params, bool $multipart = false): self
    {
        $route = Routes::ALL[$operation] ?? throw new InvalidArgumentException('Unknown DashaMail operation.');
        $path = preg_replace_callback('/\{(\w+)\}/', static function ($match) use (&$ids, &$params, $route) {
            $field = $match[1];
            $id = $ids[$field] ?? null;
            unset($ids[$field]);
            if ((! is_string($id) && ! is_int($id)) || in_array((string) $id, ['', '.', '..'], true)) {
                throw new InvalidArgumentException("Invalid path parameter {$field}.");
            }
            if (array_key_exists($field, $params) && (string) $params[$field] !== (string) $id) {
                throw new InvalidArgumentException("Conflicting path parameter {$field}.");
            }
            if (in_array($field, $route['query'], true) || in_array($field, $route['body'], true)) {
                $params[$field] = $id;
            }

            return rawurlencode((string) $id);
        }, $route['path']);
        if ($ids !== []) {
            throw new InvalidArgumentException('Unexpected path parameter.');
        }
        $query = $body = [];
        foreach ($params as $key => $value) {
            if ($value === null) {
                continue;
            }
            if (! is_string($key) || in_array(strtolower($key), ['api_key', 'authorization'], true)) {
                throw new InvalidArgumentException('Invalid parameter or credential override.');
            }
            $isQuery = in_array($key, $route['query'], true) || ($operation === 'check-message' && $key === 'transaction_id');
            $isMerge = preg_match('/^merge_[1-9][0-9]*$/D', $key) && str_contains(implode(' ', $route['body']), 'merge_1');
            if (! $isQuery && ! $isMerge && ! in_array($key, $route['body'], true)) {
                throw new InvalidArgumentException("Unknown parameter {$key} for {$operation}.");
            }
            if (in_array($key, $route['flags'], true) && ! in_array($value, [1, '1', true], true)) {
                throw new InvalidArgumentException("Omit {$key} or supply 1.");
            }
            if (in_array($key, $route['switches'], true) && ! in_array($value, [0, 1, '0', '1', false, true], true)) {
                throw new InvalidArgumentException("Omit {$key} or supply 0 or 1.");
            }
            if (is_bool($value)) {
                $value = (int) $value;
            }
            if ($isQuery) {
                if (! is_scalar($value)) {
                    throw new InvalidArgumentException("Expected a scalar query value for {$key}.");
                }
                $query[$key] = $value;
            } else {
                if (is_array($value) && in_array($key, ['headers', 'attachments', 'inline', 'batch', 'fields', 'esegment', 'choices', 'actions', 'filter', 'order', 'lists', 'campaigns', 'periods', 'metrics'], true)) {
                    $value = json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
                $body[$key] = $value;
            }
        }
        foreach ($route['required'] as $field) {
            if (! in_array($field, ['message', 'from_email'], true) || $operation !== 'send-message') {
                if (in_array(($body[$field] ?? $query[$field] ?? null), [null, '', []], true)) {
                    throw new InvalidArgumentException("Missing parameter {$field}.");
                }
            }
        }
        if ($operation === 'send-message') {
            if (trim((string) ($body['message'] ?? '')) === '' && trim((string) ($body['plain_text'] ?? '')) === '') {
                throw new InvalidArgumentException('Missing HTML or text body.');
            }
            if (empty($body['from_email'])) {
                $custom = json_decode($body['headers'] ?? '{}', true, 512, JSON_THROW_ON_ERROR);
                if (! is_array($custom) || empty(array_change_key_case($custom)['from'])) {
                    throw new InvalidArgumentException('Missing sender.');
                }
            }
        }
        if ($operation === 'optimize-image' && ! $multipart && (! is_string($body['image'] ?? null) || $body['image'] === '')) {
            throw new InvalidArgumentException('Missing parameter image; use optimizeFile() for multipart uploads.');
        }

        return new self($operation, $route['verb'], $path, $query, $route['verb'] === 'GET' || $route['body'] === [] ? null : $body, $route['status'] === 204);
    }
}
