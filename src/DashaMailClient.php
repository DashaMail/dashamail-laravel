<?php

declare(strict_types=1);

namespace DashaMail\Laravel;

use DashaMail\Laravel\Api\Decoder;
use DashaMail\Laravel\Api\Operations;
use DashaMail\Laravel\Api\Request;
use DashaMail\Laravel\Api\Response;
use DashaMail\Laravel\Contracts\Client;
use DashaMail\Laravel\Exceptions\ApiException;
use DashaMail\Laravel\Exceptions\ConnectionException;
use DashaMail\Laravel\Exceptions\InvalidResponse;
use Illuminate\Http\Client\ConnectionException as HttpConnection;
use Illuminate\Http\Client\Factory;
use InvalidArgumentException;
use SensitiveParameter;

class DashaMailClient implements Client
{
    use Operations;

    public const BASE_URL = 'https://api.dashamail.com/v2';

    private \SensitiveParameterValue $key;

    public function __construct(
        private readonly Factory $http,
        #[SensitiveParameter] string $key,
        private readonly int $timeout = 30,
        private readonly int $connectTimeout = 8,
        private readonly int $readRetries = 0,
    ) {
        if ($timeout < 1 || $connectTimeout < 1 || $readRetries < 0 || $readRetries > 3) {
            throw new InvalidArgumentException('Timeouts must be positive, read_retries must be 0..3.');
        }
        $this->key = new \SensitiveParameterValue($key);
    }

    public function __debugInfo(): array
    {
        return ['endpoint' => self::BASE_URL, 'key' => '[redacted]'];
    }

    public function __serialize(): array
    {
        throw new \LogicException('Resolve DashaMailClient inside the job, not in its constructor.');
    }

    public function withKey(#[SensitiveParameter] string $key): static
    {
        $copy = clone $this;
        $copy->key = new \SensitiveParameterValue($key);

        return $copy;
    }

    public function send(array $message): Response
    {
        return $this->sendMessage($message);
    }

    public function invoke(string $operation, array $path = [], array $params = []): Response
    {
        $request = Request::make($operation, $path, $params);
        $response = $this->execute($request);
        if ($operation === 'send-message') {
            $response->transactionId();
        }

        return $response;
    }

    /** Upload original bytes as multipart; pass response=binary for an image response. */
    public function optimizeFile(string $bytes, string $filename, array $params = []): Response
    {
        if ($bytes === '' || $filename === '' || strpbrk($filename, "\r\n") !== false || isset($params['image'])) {
            throw new InvalidArgumentException('Invalid image upload.');
        }

        return $this->execute(Request::make('optimize-image', [], $params, true), [$filename, $bytes]);
    }

    /** Upload a CSV/TXT/XLS/XLSX/ZIP import as the multipart field import-file. */
    public function importMembersFile(int|string $listId, string $contents, string $filename, array $params = []): Response
    {
        if ($contents === '' || $filename === '' || strpbrk($filename, "\r\n") !== false || isset($params['content']) || isset($params['file'])) {
            throw new InvalidArgumentException('Invalid import upload.');
        }

        return $this->execute(Request::make('import-members', ['list_id' => $listId], $params, true), [$filename, $contents], 'import-file');
    }

    /** @param null|array{string,string} $file */
    protected function execute(Request $request, ?array $file = null, string $upload = 'file'): Response
    {
        $key = $this->key->getValue();
        if (! is_string($key) || $key === '' || preg_match('/[[:cntrl:] ]/', $key)) {
            throw new InvalidArgumentException('Set a valid DASHAMAIL_API_KEY.');
        }
        $binary = ($request->query['response'] ?? '') === 'binary';
        $reads = $request->method === 'GET' ? $this->readRetries : 0;
        $url = self::BASE_URL.$request->path;
        if ($request->query !== []) {
            $url .= '?'.http_build_query($request->query, '', '&', PHP_QUERY_RFC3986);
        }
        for ($i = 0; ; $i++) {
            $pending = $this->http->withToken($key)->timeout($this->timeout)
                ->connectTimeout($this->connectTimeout)->withoutRedirecting()
                ->withHeaders(['Accept' => $binary ? 'image/*' : 'application/json', 'User-Agent' => 'dashamail-laravel/1.0.0']);
            if ($file !== null) {
                $pending->attach($upload, $file[1], $file[0]);
                foreach ($request->body ?? [] as $field => $value) {
                    $pending->attach($field, (string) $value);
                }
            } elseif ($request->body !== null) {
                $pending->withBody(json_encode((object) $request->body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'application/json');
            }
            try {
                return Decoder::decode(($file !== null ? $pending->post($url, []) : $pending->send($request->method, $url)), $request->empty, $binary);
            } catch (HttpConnection) {
                if ($i >= $reads) {
                    throw new ConnectionException('DashaMail connection failed. Check the original message ID before resending.');
                }
                $delay = 0.1 * (2 ** $i);
            } catch (ApiException $error) {
                if ($i >= $reads || ! in_array($error->status, [429, 502, 503, 504], true) || $error->retryAfter > 5) {
                    throw $error;
                }
                $delay = $error->retryAfter ?? 0.1 * (2 ** $i);
            }
            usleep((int) ($delay * 1000000));
        }
    }

    /** @return array<int|string, Response|\Throwable> One result for each submitted message. */
    public function sendBatch(array $messages): array
    {
        $results = [];
        foreach ($messages as $index => $message) {
            try {
                $results[$index] = $this->send($message);
            } catch (ApiException|ConnectionException|InvalidResponse|InvalidArgumentException|\JsonException $error) {
                $results[$index] = $error;
            }
        }

        return $results;
    }

    public function sendWithTemplate(int $id, array $variables, array $message): Response
    {
        $templates = $this->getTemplate($id)->data;
        $template = $templates[0] ?? null;
        if (! is_array($template) || ! is_string($template['html'] ?? null) || (int) ($template['id'] ?? 0) !== $id || $id <= 0) {
            throw new InvalidResponse('No matching template with HTML.');
        }
        $replace = [];
        foreach ($variables as $name => $value) {
            if (! is_scalar($value) || ! preg_match('/^[a-zA-Z0-9_]+$/D', (string) $name)) {
                throw new InvalidArgumentException('Invalid template variable.');
            }
            $replace['{{'.$name.'}}'] = htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        $message['message'] = strtr($template['html'], $replace);

        return $this->send($message);
    }
}
