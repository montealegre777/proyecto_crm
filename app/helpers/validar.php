<?php
declare(strict_types=1);

function input_string(string $key, int $max = 255, bool $required = false): ?string
{
    $value = trim((string) ($_POST[$key] ?? ''));
    if ($value === '') {
        if ($required) throw new InvalidArgumentException("El campo {$key} es obligatorio.");
        return null;
    }
    if ((function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value)) > $max) throw new InvalidArgumentException("El campo {$key} supera el máximo permitido.");
    return $value;
}

function input_int(string $key, bool $required = true): ?int
{
    $value = trim((string) ($_POST[$key] ?? ''));
    if ($value === '' && !$required) return null;
    if (!filter_var($value, FILTER_VALIDATE_INT) || (int) $value < 0) throw new InvalidArgumentException("El campo {$key} debe ser un entero válido.");
    return (int) $value;
}

function input_decimal(string $key, bool $required = true): ?float
{
    $value = str_replace(',', '.', trim((string) ($_POST[$key] ?? '')));
    if ($value === '' && !$required) return null;
    if (!is_numeric($value) || (float) $value < 0) throw new InvalidArgumentException("El campo {$key} debe ser un valor numérico válido.");
    return (float) $value;
}
