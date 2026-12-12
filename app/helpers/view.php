<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = 'publico/index'): string
{
    $base = defined('BASE_URL') ? BASE_URL : '';
    return $base . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return (defined('BASE_URL') ? BASE_URL : '') . '/assets/' . ltrim($path, '/');
}

function csrf_field(): string { return Csrf::field(); }

function current_user_name(): string
{
    $user = Auth::user();
    return $user ? trim((string) $user['nom_usu'] . ' ' . (string) $user['apellido_usu']) : 'Invitado';
}
