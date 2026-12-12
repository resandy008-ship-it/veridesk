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
            'intro_unchecked' => 'We received a file for :name, but it is not a university marksheet or degree, so it could not be checked against the registrar.',
            'docs' => ['marksheet' => 'marksheet', 'diploma' => 'degree certificate', 'transcript' => 'transcript'],
            'fields' => ['full_name' => 'Name on the registry record', 'requested_name' => 'Name', 'document_number' => 'Document number', 'date_of_birth' => 'Date of birth',
                'graduation_year' => 'Graduation year', 'gpa' => 'GPA', 'total_marks' => 'Total marks', 'institution' => 'Institution',
                'registry_record' => 'Registry record', 'registry_status' => 'Degree status', 'self_check' => 'Document quality', 'fields_compared' => 'Details compared'],
            'results' => ['pass' => 'matches the registry', 'warn' => 'needs a manual check by our team', 'fail' => 'does not match the registry'],
            'pass_value' => ':field: matches the registry (:reg)',
            'fail_value' => ':field: the document says :doc, the registry says :reg',
            'special' => ['registry_record' => 'No matching record was found in the registry. Please confirm with the university directly before relying on this document.',
                'requested_name' => 'The name on the document is not the name in the request.',
                'conferred' => 'The university records this degree as conferred.', 'revoked' => 'The university records this degree as revoked.', 'withheld' => 'The university is withholding this result.'],
            'result' => 'Result: :verdict.',
            'details' => 'Details:',
            'outro' => 'This result was prepared by VeriDesk and approved by a member of our team.',
            'verdicts' => ['verified' => 'Verified', 'needs_review' => 'Needs review', 'mismatch' => 'Mismatch'],
        ],
        'id' => [
            'subject' => 'Hasil verifikasi untuk :name: :verdict',
            'hello' => 'Halo,',
            'intro' => 'Kami telah memeriksa :doc atas nama :name ke data registrar universitas.',
            'intro_unchecked' => 'Kami menerima berkas atas nama :name, tetapi berkas itu bukan transkrip atau ijazah perguruan tinggi, sehingga tidak dapat dicek ke registrar.',
            'docs' => ['marksheet' => 'transkrip nilai', 'diploma' => 'ijazah', 'transcript' => 'transkrip'],
            'fields' => ['full_name' => 'Nama pada data registry', 'requested_name' => 'Nama', 'document_number' => 'Nomor dokumen', 'date_of_birth' => 'Tanggal lahir',
                'graduation_year' => 'Tahun lulus', 'gpa' => 'IPK', 'total_marks' => 'Total nilai', 'institution' => 'Institusi',
                'registry_record' => 'Data registry', 'registry_status' => 'Status gelar', 'self_check' => 'Kualitas dokumen', 'fields_compared' => 'Rincian yang dibandingkan'],
            'results' => ['pass' => 'sesuai dengan registry', 'warn' => 'perlu dicek manual oleh tim kami', 'fail' => 'tidak sesuai dengan registry'],
            'pass_value' => ':field: sesuai dengan registry (:reg)',
            'fail_value' => ':field: dokumen menulis :doc, registry mencatat :reg',
            'special' => ['registry_record' => 'Data yang cocok tidak ditemukan di registry. Mohon konfirmasi langsung ke universitas sebelum memakai dokumen ini.',
                'requested_name' => 'Nama pada dokumen tidak sama dengan nama dalam permintaan.',
                'conferred' => 'Universitas mencatat gelar ini sebagai sah diberikan.', 'revoked' => 'Universitas mencatat gelar ini sebagai dicabut.', 'withheld' => 'Universitas sedang menahan hasil ini.'],
            'result' => 'Hasil: :verdict.',
            'details' => 'Rincian:',
            'outro' => 'Hasil ini disiapkan oleh VeriDesk dan disetujui oleh anggota tim kami.',
            'verdicts' => ['verified' => 'Terverifikasi', 'needs_review' => 'Perlu ditinjau', 'mismatch' => 'Tidak cocok'],
        ],
    ];

    public static function draft(Application $case, string $to, string $language = 'en'): OutboundEmail
    {
        $t = self::TEXT[$language] ?? self::TEXT['en'];
        $name = $case->applicant_name ?: 'the applicant';
        $verdict = $t['verdicts'][$case->verdict] ?? $case->verdict;
        $kind = $case->documents()->first()?->kind;
        $doc = $t['docs'][$kind] ?? $t['docs']['diploma'];
        $replace = fn (string $s) => strtr($s, [':name' => $name, ':verdict' => $verdict, ':doc' => $doc]);
        $checked = isset($t['docs'][$kind]);

        $lines = [$t['hello'], '', $replace($t[$checked ? 'intro' : 'intro_unchecked']), $replace($t['result']), ''];
        // Field-by-field results in the reply's language; the officer's own notes ("may be forged", "ask the university") stay inside VeriDesk.
        $shown = ['gpa', 'total_marks', 'graduation_year', 'institution']; // values the requester may ask about; no ID numbers or birth dates
        $details = $checked ? $case->checks()->get()->map(fn ($c) => match (true) {
            $c->field === 'requested_name' => $c->result === 'pass' ? null : $t['special']['requested_name'],
            $c->field === 'registry_record' => $t['special']['registry_record'],
            in_array($c->field, $shown, true) && $c->result !== 'warn' && $c->registry_value !== null => strtr($t[$c->result.'_value'],
                [':field' => $t['fields'][$c->field], ':doc' => $c->document_value, ':reg' => $c->registry_value]),
            $c->field === 'registry_status' => $t['special'][['pass' => 'conferred', 'fail' => 'revoked'][$c->result] ?? 'withheld'],
            default => ($t['fields'][$c->field] ?? $c->field).': '.$t['results'][$c->result],
        })->filter()->unique()->values() : collect();
        if ($details->isNotEmpty()) {
            $lines[] = $t['details'];
            foreach ($details as $line) {
                $lines[] = "- {$line}";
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
