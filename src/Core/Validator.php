<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
    public static function email(string $value): bool
    {
        return $value !== '' && strlen($value) <= 255 && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function password(string $value): bool
    {
        return mb_strlen($value) >= 8 && mb_strlen($value) <= 128;
    }

    public static function name(string $value): bool
    {
        $len = mb_strlen(trim($value));
        return $len >= 1 && $len <= 100;
    }

    public static function inList(string $value, array $allowed): bool
    {
        return in_array($value, $allowed, true);
    }
}

