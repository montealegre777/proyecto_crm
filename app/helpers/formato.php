<?php
declare(strict_types=1);

function money(mixed $value): string
{
    return '$' . number_format((float) $value, 0, ',', '.');
}

function date_label(?string $value, bool $withTime = false): string
{
    if (!$value) return '—';
    try { return (new DateTimeImmutable($value))->format($withTime ? 'd/m/Y H:i' : 'd/m/Y'); }
    catch (Throwable) { return $value; }
}
