<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\Validator;

final class AprendizValidator
{
    /**
     * @param array<string, mixed> $data
     * @return array{0: array<string, string>, 1: array<string, mixed>}
     */
    public static function validate(array $data, ?int $ignoreId = null): array
    {
        $rules = [
            'documento' => 'required|regex:/^[0-9]{6,15}$/|unique:aprendices,documento' . ($ignoreId ? ',' . $ignoreId : ''),
            'nombre' => 'required|min:3|max:150',
            'correo' => 'required|email|max:150',
            'programa' => 'required|min:3|max:150',
            'estado' => 'required|in:Activo,Inactivo',
        ];

        return Validator::validate(
            $data,
            $rules,
            self::labels(),
            [
                'documento.regex' => 'El documento debe contener entre 6 y 15 dígitos numéricos.',
                'documento.unique' => 'Ya existe un aprendiz registrado con este documento.',
                'correo.email' => 'El correo electrónico no tiene un formato válido.',
                'estado.in' => 'El estado debe ser Activo o Inactivo.',
            ]
        );
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            'documento' => 'documento',
            'nombre' => 'nombre',
            'correo' => 'correo',
            'programa' => 'programa',
            'estado' => 'estado',
        ];
    }
}
