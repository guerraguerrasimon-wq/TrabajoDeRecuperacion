<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Response;

abstract class ApiController
{
    /**
     * @param array<int, mixed>|array<string, mixed> $data
     * @param array<string, mixed> $meta
     */
    protected function success(
        array $data,
        string $message = 'Operación realizada correctamente.',
        int $status = 200,
        array $meta = [],
        array $headers = []
    ): never {
        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        Response::json($payload, $status, $headers);
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $meta
     */
    protected function error(
        string $message,
        int $status,
        array $errors = [],
        array $meta = []
    ): never {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        Response::json($payload, $status);
    }
}
