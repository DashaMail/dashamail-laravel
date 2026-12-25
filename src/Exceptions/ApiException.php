<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Exceptions;

use RuntimeException;

final class ApiException extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        public readonly int $apiCode,
        public readonly ?int $retryAfter = null,
        public readonly ?string $requiredScope = null,
        #[\SensitiveParameter] public readonly array $details = [],
    ) {
        parent::__construct("DashaMail REST v2: HTTP {$status}, API code {$apiCode}", $apiCode);
    }
}
