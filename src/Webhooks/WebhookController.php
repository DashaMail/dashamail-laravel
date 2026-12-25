<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Webhooks;

use DashaMail\Laravel\Webhooks\Jobs\ProcessWebhook;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class WebhookController
{
    public function __invoke(Request $request, Repository $config, Processor $processor, Dispatcher $bus): Response
    {
        $settings = $config->get('dashamail.webhooks', []);
        $key = $settings['key'] ?? null;
        if (empty($settings['enabled']) || ! is_string($key) || trim($key) === '') {
            return new Response('', 503);
        }
        $max = (int) ($settings['max_bytes'] ?? 262144);
        if ((int) $request->headers->get('Content-Length') > $max || strlen($request->getContent()) > $max) {
            return new Response('', 413);
        }
        $post = $request->isJson() ? $request->json()->all() : $request->request->all();
        foreach (['email', 'message_id', 'secret'] as $name) {
            if (! isset($post[$name]) || ! is_string($post[$name]) || trim($post[$name]) === '') {
                return new Response('', 401);
            }
        }
        $matched = false;
        foreach ([$key, $settings['previous_key'] ?? null] as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                $matched = hash_equals(md5($post['email'].$post['message_id'].$candidate), $post['secret']) || $matched;
            }
        }
        if (! $matched) {
            return new Response('', 401);
        }
        $type = $post['event'] ?? '';
        if (! is_string($type) || ! preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $type)
            || ! is_string($post['event_time'] ?? null) || trim($post['event_time']) === ''
            || ! filter_var($post['email'], FILTER_VALIDATE_EMAIL)
            || preg_match('/[\r\n]/', $post['message_id'])) {
            return new Response('', 422);
        }
        $fields = array_intersect_key($post, array_flip(['event', 'email', 'message_id', 'event_time', 'code', 'description', 'reason', 'error', 'url', 'custom_vars', 'transaction_id']));
        foreach ($fields as $field => $value) {
            if ($field !== 'custom_vars' && $value !== null && ! is_scalar($value)) {
                return new Response('', 422);
            }
        }
        if (is_string($fields['custom_vars'] ?? null)) {
            try {
                $fields['custom_vars'] = json_decode($fields['custom_vars'], true, 32, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                return new Response('', 422);
            }
        }
        if (isset($fields['custom_vars']) && ! is_array($fields['custom_vars'])) {
            return new Response('', 422);
        }
        if (! empty($settings['queue'])) {
            $job = (new ProcessWebhook($fields))->onConnection($settings['connection'] ?? null)->onQueue($settings['queue']);
            $bus->dispatch($job);

            return new Response('', 202);
        }
        $processor->handle($fields);

        return new Response('', 200);
    }
}
