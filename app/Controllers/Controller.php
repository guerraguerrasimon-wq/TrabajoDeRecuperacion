<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;

abstract class Controller
{
    /**
     * @param array<string, mixed> $data
     */
    protected function render(string $view, array $data = [], string $layout = 'layouts/app'): void
    {
        View::render($view, $data, $layout);

        // Los errores y valores antiguos solo deben sobrevivir al primer render.
        \App\Core\Session::remove('errors');
        \App\Core\Session::remove('old');
    }

    protected function redirect(string $path, int $status = 302): never
    {
        Response::redirect($path, $status);
    }

    protected function verifyCsrf(): void
    {
        Csrf::verifyOrFail((string) Request::input('_token', ''));
    }

    protected function abort(int $status, string $message): never
    {
        throw new HttpException($status, $message);
    }

    /**
     * @return array<string, mixed>
     */
    protected function findAprendizOrFail(int $id): array
    {
        $aprendiz = \App\Models\Aprendiz::find($id);

        if ($aprendiz === null) {
            $this->abort(404, 'El aprendiz solicitado no existe o ya fue eliminado.');
        }

        return $aprendiz;
    }
}
