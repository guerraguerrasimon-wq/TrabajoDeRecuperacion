<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    /**
     * @param array<string, mixed> $data
     * @param array<string, string|array<int, string>> $rules
     * @param array<string, string> $labels
     * @param array<string, string> $customMessages Clave "campo.regla" o "campo".
     * @return array{0: array<string, string>, 1: array<string, mixed>}
     */
    public static function validate(array $data, array $rules, array $labels = [], array $customMessages = []): array
    {
        $errors = [];
        $clean = [];

        foreach ($rules as $field => $fieldRules) {
            $rulesList = is_array($fieldRules) ? $fieldRules : explode('|', $fieldRules);
            $value = $data[$field] ?? null;

            if (is_string($value)) {
                $value = trim($value);
            }

            $label = $labels[$field] ?? str_replace('_', ' ', $field);
            $required = in_array('required', $rulesList, true);

            if (!$required && ($value === null || $value === '')) {
                $clean[$field] = $value;
                continue;
            }

            foreach ($rulesList as $rule) {
                [$name, $parameter] = array_pad(explode(':', $rule, 2), 2, null);
                $messageKey = $field . '.' . $name;
                $message = $customMessages[$messageKey] ?? $customMessages[$field] ?? null;

                if ($name === 'required') {
                    if ($value === null || $value === '' || (is_array($value) && $value === [])) {
                        $errors[$field] = $message ?? 'El campo ' . $label . ' es obligatorio.';
                        break;
                    }
                    continue;
                }

                if ($value === null || $value === '') {
                    continue;
                }

                if ($name === 'email') {
                    if (!filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
                        $errors[$field] = $message ?? 'El campo ' . $label . ' debe contener un correo electrónico válido.';
                        break;
                    }
                } elseif ($name === 'max') {
                    $max = (int) $parameter;
                    if (mb_strlen((string) $value) > $max) {
                        $errors[$field] = $message ?? 'El campo ' . $label . ' no debe superar ' . $max . ' caracteres.';
                        break;
                    }
                } elseif ($name === 'min') {
                    $min = (int) $parameter;
                    if (mb_strlen((string) $value) < $min) {
                        $errors[$field] = $message ?? 'El campo ' . $label . ' debe tener al menos ' . $min . ' caracteres.';
                        break;
                    }
                } elseif ($name === 'in') {
                    $allowed = explode(',', (string) $parameter);
                    if (!in_array((string) $value, $allowed, true)) {
                        $errors[$field] = $message ?? 'El campo ' . $label . ' debe ser uno de: ' . implode(', ', $allowed) . '.';
                        break;
                    }
                } elseif ($name === 'numeric') {
                    if (!is_numeric((string) $value)) {
                        $errors[$field] = $message ?? 'El campo ' . $label . ' debe ser numérico.';
                        break;
                    }
                } elseif ($name === 'regex') {
                    if (@preg_match((string) $parameter, (string) $value) !== 1) {
                        $errors[$field] = $message ?? 'El formato del campo ' . $label . ' no es válido.';
                        break;
                    }
                } elseif ($name === 'unique') {
                    $parts = explode(',', (string) $parameter);
                    $table = $parts[0] ?? '';
                    $column = $parts[1] ?? '';
                    $ignoreId = isset($parts[2]) && $parts[2] !== '' ? (int) $parts[2] : null;

                    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table) || !preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
                        continue;
                    }

                    $sql = 'SELECT COUNT(*) FROM `' . $table . '` WHERE `' . $column . '` = :value';
                    if ($ignoreId !== null) {
                        $sql .= ' AND id <> :ignore_id';
                    }

                    $statement = Database::connection()->prepare($sql);
                    $statement->bindValue(':value', (string) $value);
                    if ($ignoreId !== null) {
                        $statement->bindValue(':ignore_id', $ignoreId, \PDO::PARAM_INT);
                    }
                    $statement->execute();

                    if ((int) $statement->fetchColumn() > 0) {
                        $errors[$field] = $message ?? 'El ' . $label . ' ya se encuentra registrado.';
                        break;
                    }
                }
            }

            $clean[$field] = $value;
        }

        return [$errors, $clean];
    }
}
