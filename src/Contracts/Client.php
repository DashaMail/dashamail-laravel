<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Contracts;

use DashaMail\Laravel\Api\Response;

interface Client
{
    public function send(array $message): Response;

    public function invoke(string $operation, array $path = [], array $params = []): Response;
}
