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

    /** Masks document numbers and dates inside free text (step reasons, answers, audit details) for reviewers. */
    public static function text(?string $text): ?string
    {
        if ($text === null || ! self::shouldMask()) {
            return $text;
        }

        // Indian and Indonesian number shapes, including misreads such as an O for a 0, and ISO dates.
        return preg_replace_callback('/\b(?:[A-Z]{2}[0-9O]{2}-[0-9O]{6}|[A-Z]{3}-[0-9O]{4}-[0-9O]{7}|\d{4}-\d{2}-\d{2})\b/',
            fn ($m) => self::value($m[0]), $text);
    }

    /** "KU23-104582" -> "KU•••••••82", "2001-04-17" -> "20••••••17" */
    public static function value(?string $value): ?string
    {
        if ($value === null || mb_strlen($value) <= 4) {
            return $value === null ? null : str_repeat('•', mb_strlen($value));
        }

        return mb_substr($value, 0, 2).str_repeat('•', mb_strlen($value) - 4).mb_substr($value, -2);
    }
}
