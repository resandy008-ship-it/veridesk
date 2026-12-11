<?php

namespace App\Agent;

use App\Models\Application;
use App\Models\OutboundEmail;

/**
 * Writes the result email from the checks, with a fixed template, so the email can only say what the checks say.
 * It is saved as a draft: nothing is sent until a person clicks "Approve and send".
 */
class EmailDrafter
{
    private const TEXT = [
        'en' => [
            'subject' => 'Verification result for :name: :verdict',
            'hello' => 'Hello,',
            'intro' => 'We checked the :doc for :name against the university registrar.',
            'result' => 'Result: :verdict.',
            'details' => 'Details:',
            'outro' => 'This result was prepared by VeriDesk and approved by a member of our team.',
            'verdicts' => ['verified' => 'Verified', 'needs_review' => 'Needs review', 'mismatch' => 'Does not match the registry'],
        ],
        'id' => [
            'subject' => 'Hasil verifikasi untuk :name: :verdict',
            'hello' => 'Halo,',
            'intro' => 'Kami telah memeriksa :doc atas nama :name ke data registrar universitas.',
            'result' => 'Hasil: :verdict.',
            'details' => 'Rincian:',
            'outro' => 'Hasil ini disiapkan oleh VeriDesk dan disetujui oleh anggota tim kami.',
            'verdicts' => ['verified' => 'Terverifikasi', 'needs_review' => 'Perlu ditinjau', 'mismatch' => 'Tidak cocok dengan registry'],
        ],
    ];

    public static function draft(Application $case, string $to, string $language = 'en'): OutboundEmail
    {
        $t = self::TEXT[$language] ?? self::TEXT['en'];
        $name = $case->applicant_name ?: 'the applicant';
        $verdict = $t['verdicts'][$case->verdict] ?? $case->verdict;
        $doc = $case->documents()->first()?->kind ?? 'document';
        $replace = fn (string $s) => strtr($s, [':name' => $name, ':verdict' => $verdict, ':doc' => $doc]);

        $lines = [$t['hello'], '', $replace($t['intro']), $replace($t['result']), ''];
        if ($case->verdict_reasons) {
            $lines[] = $t['details'];
            foreach ($case->verdict_reasons as $reason) {
                $lines[] = "- {$reason}";
            }
            $lines[] = '';
        }
        $lines[] = $t['outro'];

        $case->emails()->where('status', 'draft')->delete();

        return $case->emails()->create([
            'to' => $to,
            'subject' => $replace($t['subject']),
            'body' => implode("\n", $lines),
        ]);
    }
}
