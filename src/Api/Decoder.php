<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Api;

use DashaMail\Laravel\Exceptions\ApiException;
use DashaMail\Laravel\Exceptions\InvalidResponse;
use Illuminate\Http\Client\Response as HttpResponse;

final class Decoder
{
    public static function decode(HttpResponse $http, bool $empty, bool $binary): Response
    {
        $status = $http->status();
        $raw = $http->body();
        if ($status === 204 && $empty) {
            return new Response(null, 204);
        }
        $type = strtolower(trim(explode(';', (string) $http->header('Content-Type'))[0]));
        if ($http->successful() && $type === 'text/csv') {
            return new Response($raw, $status, contentType: $type, headers: $http->headers());
        }
        if ($binary && $http->successful() && str_starts_with($type, 'image/') && $raw !== '') {
            return new Response($raw, $status, contentType: $type, headers: $http->headers());
        }
        $env = json_decode($raw, true, 512, JSON_BIGINT_AS_STRING);
        $response = $env['response'] ?? null;
        $msg = $env['error'] ?? $response['msg'] ?? [];
        $code = $msg['code'] ?? $msg['err_code'] ?? 0;
        if (! $http->successful() || isset($env['error']) || (int) $code !== 0) {
            $retry = trim((string) $http->header('Retry-After'));
            $delay = ctype_digit($retry) ? (int) $retry : (($date = strtotime($retry)) ? max(0, $date - time()) : null);
            $details = is_array($msg['details'] ?? null) ? $msg['details'] : [];
            $scope = $details['required_scope'] ?? $msg['required_scope'] ?? null;
            throw new ApiException($status, (int) $code, $delay, is_string($scope) ? $scope : null, $details);
        }
        if ($binary || ! is_array($response) || ! array_key_exists('data', $response)) {
            throw new InvalidResponse('Missing DashaMail payload or invalid content type.');
        }
        $data = $response['data'];
        if ($data === null) {
            throw new InvalidResponse('Missing DashaMail data payload.');
        }
        if ($data === false) {
            throw new InvalidResponse('Negative DashaMail acknowledgement.');
        }
        if (is_array($data)) {
            foreach (['deleted', 'success', 'ok', 'removed'] as $key) {
                if (array_key_exists($key, $data) && ! in_array($data[$key], [true, 1, '1', 'true'], true)) {
                    throw new InvalidResponse('Negative DashaMail acknowledgement.');
                }
            }
        }
        if ($empty && $data !== true) {
            if (! is_array($data) || array_is_list($data)) {
                throw new InvalidResponse('Deletion was not confirmed.');
            }
        }
        $meta = $response['meta'] ?? $env['meta'] ?? [];

        return new Response($data, $status, is_array($meta) ? $meta : [], $env);
    }
}
