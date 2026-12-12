<?php

namespace App\Agent;

/**
 * Code checks on what Gemini read, before anything is compared with the registry.
 * A failed check does not mean fraud. It means "a person should look", or "I may have misread".
 */
class SelfCheck
{
    /** Number formats used by the demo registry. */
    public const NUMBER_FORMATS = [
        'IN' => '/^[A-Z]{2}\d{2}-\d{6}$/',
        'ID' => '/^[A-Z]{3}-\d{4}-\d{7}$/',
    ];

    public const MIN_CONFIDENCE = 0.7;

    public static function run(array $reading): array
    {
        $f = fn (string $key) => $reading['fields'][$key]['value'] ?? null;
        $issues = [];

        if ($reading['document_type'] === 'other') {
            $issues[] = ['code' => 'not_academic', 'message' => 'This does not look like a marksheet or diploma.'];

            return $issues;
        }

        if ($reading['document_type'] === 'school') {
            $issues[] = ['code' => 'unsupported', 'message' => 'This is a school certificate. VeriDesk checks university records only.'];

            return $issues;
        }

        if (! $reading['legible']) {
            $issues[] = ['code' => 'illegible', 'message' => 'Parts of the document are hard to read.'];
        }

        foreach ($reading['fields'] as $key => $field) {
            if ($field['confidence'] < self::MIN_CONFIDENCE) {
                $issues[] = ['code' => 'low_confidence', 'message' => "Not sure I read the {$key} correctly (\"{$field['value']}\")."];
            }
        }

        $number = $f('document_number');
        $format = self::NUMBER_FORMATS[$reading['country']] ?? null;
        if ($number && $format && ! preg_match($format, strtoupper($number))) {
            $issues[] = ['code' => 'number_format', 'message' => "The number \"{$number}\" does not follow the usual format, I may have misread a character."];
        }

        $total = self::number($f('total_marks'));
        $subjects = collect($reading['subjects'])->pluck('marks')->filter(fn ($m) => is_numeric($m));
        if ($total !== null && $subjects->count() >= 3 && abs($subjects->sum() - $total) > 0.5) {
            $issues[] = ['code' => 'marks_sum', 'message' => "Subject marks add up to {$subjects->sum()}, but the printed total is {$total}."];
        }

        $gpa = self::number($f('gpa'));
        $scale = self::number($f('gpa_scale'));
        if ($gpa !== null && $scale && $gpa > $scale) {
            $issues[] = ['code' => 'gpa_scale', 'message' => "A GPA of {$gpa} is higher than its scale of {$scale}."];
        }

        $year = (int) $f('graduation_year');
        if ($year && ($year > (int) date('Y') || $year < 1950)) {
            $issues[] = ['code' => 'year', 'message' => "Graduation year {$year} is not possible."];
        }

        return $issues;
    }

    /** "3,81" -> 3.81, "1988 / 2400" -> 1988, "8.9 / 10" -> 8.9 */
    public static function number(?string $value): ?float
    {
        if ($value === null || ! preg_match('/\d+(?:[.,]\d+)?/', $value, $m)) {
            return null;
        }

        return (float) str_replace(',', '.', $m[0]);
    }
}
