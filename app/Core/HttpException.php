<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class HttpException extends RuntimeException
{
    /** @var array<string, string> */
    private array $headers;

    public function __construct(
        private readonly int $statusCode,
        string $message,
        array $headers = []
    ) {
        parent::__construct($message);
        $this->headers = $headers;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return $this->headers;
    }
}
