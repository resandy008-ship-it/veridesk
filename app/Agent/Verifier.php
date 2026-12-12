<?php

namespace App\Agent;

use App\Models\Application;

/**
 * Compares what was read from the document with the registry record, field by field, in plain code.
 * The verdict comes from these rules, never from the language model:
 *   any fail -> mismatch, any warn -> needs_review, otherwise verified.
 */
class Verifier
{
    public static function verify(Application $case, array $reading, ?array $record, array $context = []): array
    {
        $case->checks()->delete();
        $f = fn (string $key) => $reading['fields'][$key] ?? null;
        $add = function (string $field, string $result, string $reason, ?array $doc = null, $registry = null) use ($case) {
            $case->checks()->create([
                'field' => $field,
                'document_value' => $doc['value'] ?? null,
                'registry_value' => $registry === null ? null : (string) $registry,
                'source_snippet' => $doc['source'] ?? null,
                'confidence' => $doc['confidence'] ?? null,
                'result' => $result,
                'reason' => $reason,
            ]);
        };

        if ($reading['document_type'] === 'other') {
            $add('document_type', 'warn', 'This is not an academic document, so there is nothing to verify. Ask for the right file.');

            return self::verdict($case);
        }

        if ($reading['document_type'] === 'school') {
            $add('document_type', 'warn', 'This is a school certificate (for example an SMA ijazah). VeriDesk checks university marksheets and degrees only, so a person must check this one by hand.');

            return self::verdict($case);
        }

        foreach ($reading['self_checks'] as $issue) {
            $add('self_check', 'warn', $issue['message']);
        }

        if (! empty($context['requested_name']) && $f('full_name')) {
            [$result, $reason] = self::nameRule($context['requested_name'], $f('full_name')['value'], 'the name in your request');
            $add('requested_name', $result, $reason, $f('full_name')); // compared with the request, not the registry
        }

        if (! $record) {
            // Not found is not proof of forgery: the registry may simply not hold this graduate. A person decides.
            $add('registry_record', 'warn', 'The registrar has no graduate with this number'.(($context['searched'] ?? false) ? ', and no close match by name' : '').'. The document may be forged, or the registry may not hold this record. Ask the university directly before deciding.', $f('document_number'));

            return self::verdict($case);
        }

        $number = $f('document_number');
        $same = $number && self::key($number['value']) === self::key($record['number']);
        $add('document_number', $same ? 'pass' : 'warn', $same
            ? 'Found in the registry.'
            : 'The number on the document differs from the registry record that matched by name. A typing or printing error is possible, but a person should confirm.',
            $number, $record['number']);

        [$result, $reason] = self::nameRule($record['full_name'], $f('full_name')['value'] ?? '', 'the registry');
        $add('full_name', $result, $reason, $f('full_name'), $record['full_name']);

        if ($f('date_of_birth') && ! empty($record['date_of_birth'])) {
            $ok = $f('date_of_birth')['value'] === $record['date_of_birth'];
            $add('date_of_birth', $ok ? 'pass' : 'fail', $ok ? 'Same date of birth.' : 'Date of birth differs from the registry.', $f('date_of_birth'), $record['date_of_birth']);
        }

        if ($f('graduation_year')) {
            $ok = (int) $f('graduation_year')['value'] === (int) $record['graduation_year'];
            $add('graduation_year', $ok ? 'pass' : 'fail', $ok ? 'Same graduation year.' : 'Graduation year differs from the registry.', $f('graduation_year'), $record['graduation_year']);
        }

        if ($f('gpa')) {
            $gpa = SelfCheck::number($f('gpa')['value']);
            $ok = $gpa !== null && abs($gpa - $record['cgpa']) < 0.05;
            $add('gpa', $ok ? 'pass' : 'fail', ($ok ? 'Same GPA. ' : 'GPA differs from the registry. ').self::gpaNote($record['cgpa'], $record['cgpa_scale']), $f('gpa'), "{$record['cgpa']} / {$record['cgpa_scale']}");
        }

        if ($f('total_marks') && isset($record['total_marks'])) {
            $ok = SelfCheck::number($f('total_marks')['value']) == $record['total_marks'];
            $add('total_marks', $ok ? 'pass' : 'fail', $ok ? 'Same total marks.' : 'Total marks differ from the registry: the document may have been edited.', $f('total_marks'), $record['total_marks']);
        }

        if ($f('institution')) {
            [$a, $b] = [self::key($f('institution')['value']), self::key($record['institution'])];
            similar_text($a, $b, $pct);
            $same = $pct >= 80 || str_contains($a, $b) || str_contains($b, $a); // "Kaveri University" vs "Kaveri University (fictional)"
            $add('institution', $same ? 'pass' : 'warn', $same ? 'Same institution.' : 'The institution name looks different.', $f('institution'), $record['institution']);
        }

        // Name and number alone are too thin for Verified: at least one grade, year or date must agree too.
        if ($case->checks()->whereIn('field', ['date_of_birth', 'graduation_year', 'gpa', 'total_marks'])->doesntExist()) {
            $add('fields_compared', 'warn', 'Only the name and number could be compared: no grade, year or date of birth was read. A person should confirm.');
        }

        [$result, $reason] = match ($record['status']) {
            'conferred' => ['pass', 'The degree is conferred.'],
            'withheld' => ['warn', 'The university is withholding this result. Ask the university why before accepting it.'],
            'revoked' => ['fail', 'The university has revoked this degree.'],
            default => ['warn', "Registry status: {$record['status']}."],
        };
        $add('registry_status', $result, $reason, null, $record['status']);

        return self::verdict($case);
    }

    /** @return array{0: string, 1: string} */
    public static function nameRule(string $expected, string $actual, string $against): array
    {
        $score = self::nameScore($expected, $actual);

        return match (true) {
            $score >= 95 => ['pass', "Name matches {$against}."],
            $score >= 80 => ['warn', "Name is close to {$against} but not the same ({$score}% similar)."],
            default => ['fail', "Name does not match {$against} ({$score}% similar)."],
        };
    }

    /** Similarity of two names in percent, ignoring case, punctuation and word order. */
    public static function nameScore(string $a, string $b): int
    {
        $norm = function (string $s) {
            $words = preg_split('/\s+/', trim(preg_replace('/[^a-z ]/', ' ', strtolower($s))));
            sort($words);

            return implode(' ', $words);
        };
        similar_text($norm($a), $norm($b), $pct);

        return (int) floor($pct);
    }

    private static function gpaNote(float $gpa, float $scale): string
    {
        // Linear conversion for reference only: there is no official 10-point to 4-point formula.
        return $scale == 10 ? 'For reference: about '.number_format($gpa / 10 * 4, 2).' on a 4-point scale.' : '';
    }

    private static function key(string $s): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $s));
    }

    /** @return array{verdict: string, reasons: array} */
    private static function verdict(Application $case): array
    {
        $checks = $case->checks()->get();
        $verdict = match (true) {
            $checks->contains('result', 'fail') => 'mismatch',
            $checks->contains('result', 'warn') => 'needs_review',
            default => 'verified',
        };
        $reasons = $checks->whereIn('result', $verdict === 'verified' ? ['pass'] : ['fail', 'warn'])->pluck('reason')->values()->all();
        $case->update(['verdict' => $verdict, 'verdict_reasons' => $reasons]);

        return ['verdict' => $verdict, 'reasons' => $reasons];
    }
}
