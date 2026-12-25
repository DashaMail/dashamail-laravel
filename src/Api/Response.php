<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Api;

use DashaMail\Laravel\Exceptions\InvalidResponse;

/** REST v2 envelope. Raw may include subscriber data, so keep it out of logs. */
final readonly class Response
{
    public function __construct(
        public mixed $data,
        public int $status = 200,
        public array $meta = [],
        public array $raw = [],
        public ?string $contentType = null,
        public array $headers = [],
    ) {}

    public function transactionId(): string
    {
        $id = is_array($this->data) ? ($this->data['transaction_id'] ?? null) : null;
        if ((! is_string($id) && ! is_int($id)) || trim((string) $id) === '' || preg_match('/[\r\n]/', (string) $id)) {
            throw new InvalidResponse('Missing transaction_id. Check the original message_id before resubmitting.');
        }

        return (string) $id;
    }

    /** Accepted records and rejected rows can coexist in one successful response. */
    public function acceptedMembers(): array
    {
        $members = $this->data['members'] ?? [];
        if (is_string($members)) {
            if ($members === '') {
                $members = [];
            } else {
                try {
                    $members = json_decode($members, true, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
                } catch (\JsonException) {
                    throw new InvalidResponse('Invalid batch members.');
                }
            }
        }
        if (! is_array($members) || ! array_is_list($members)) {
            throw new InvalidResponse('Invalid batch members.');
        }

        return $members;
    }

    public function rejectionCounts(): array
    {
        $result = [];
        foreach (['unsubscribed_count', 'bounced_count', 'fake_count'] as $field) {
            $value = is_array($this->data) ? ($this->data[$field] ?? null) : null;
            if (is_numeric($value)) {
                $result[$field] = (int) $value;
            }
        }

        return $result;
    }
}
