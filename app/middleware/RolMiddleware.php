<?php
declare(strict_types=1);

final class RolMiddleware
{
    public static function allow(array $roles): bool
    {
        return Auth::check() && in_array(Auth::role(), $roles, true);
    }
}
