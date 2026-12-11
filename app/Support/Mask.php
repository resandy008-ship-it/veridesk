<?php

namespace App\Support;

/** Reviewers see identity numbers masked; admins see them in full. */
class Mask
{
    public const FIELDS = ['document_number', 'date_of_birth'];

    public static function shouldMask(): bool
    {
        return ! (auth()->user()?->isAdmin() ?? false);
    }

    public static function field(string $field, ?string $value): ?string
    {
        return in_array($field, self::FIELDS, true) && self::shouldMask() ? self::value($value) : $value;
    }

    /** "KU23-104582" -> "KU••••••82", "2001-04-17" -> "••••••••17" */
    public static function value(?string $value): ?string
    {
        if ($value === null || mb_strlen($value) <= 4) {
            return $value === null ? null : str_repeat('•', mb_strlen($value));
        }

        return mb_substr($value, 0, 2).str_repeat('•', mb_strlen($value) - 4).mb_substr($value, -2);
    }
}
