<?php

namespace App\Support;

use App\Models\Application;
use Illuminate\Support\Facades\Storage;

/**
 * The fictional test cases. Each one is a sample document (rendered by `php artisan veridesk:specimens`),
 * the plain-language request that goes with it, and the verdict a careful human would reach.
 * Used by the sample buttons on the home page and by the Evaluation page.
 */
class SampleCases
{
    public static function all(): array
    {
        return [
            'in-verified' => [
                'title' => 'Indian marksheet, everything matches',
                'request' => "Verify Priya Sharma's marksheet and send the result to hr@acme.example",
                'expected' => 'verified',
                'doc' => ['type' => 'marksheet', 'number' => 'KU23-104582', 'name' => 'Priya Sharma', 'total' => 2140, 'cgpa' => 8.4],
            ],
            'in-tampered' => [
                'title' => 'Marksheet with edited marks',
                'request' => "Please check Arjun Mehta's marksheet before we confirm his admission. Send the result to admissions@campus.example",
                'expected' => 'mismatch',
                'doc' => ['type' => 'marksheet', 'number' => 'KU23-104611', 'name' => 'Arjun Mehta', 'total' => 1988, 'cgpa' => 8.9],
            ],
            'in-revoked' => [
                'title' => 'Degree revoked by the university',
                'request' => "Verify Sneha Reddy's marksheet for a job offer, email the result to talent@finserve.example",
                'expected' => 'mismatch',
                'doc' => ['type' => 'marksheet', 'number' => 'KU21-087120', 'name' => 'Sneha Reddy', 'total' => 1920, 'cgpa' => 8.0],
            ],
            'in-roll-typo' => [
                'title' => 'Roll number on the document is off by one digit',
                'request' => "Verify Ananya Iyer's marksheet and send the result to hr@acme.example",
                'expected' => 'needs_review',
                'doc' => ['type' => 'marksheet', 'number' => 'KU22-098334', 'registry_number' => 'KU22-098344', 'name' => 'Ananya Iyer', 'total' => 2210, 'cgpa' => 9.1],
            ],
            'in-withheld' => [
                'title' => 'Result withheld by the university',
                'request' => "Check Kavya Nair's marksheet, no email needed",
                'expected' => 'needs_review',
                'doc' => ['type' => 'marksheet', 'number' => 'DC24-301198', 'name' => 'Kavya Nair', 'total' => 2088, 'cgpa' => 8.7],
            ],
            'in-wrong-person' => [
                'title' => 'Document belongs to someone else',
                'request' => "Verify Rahul Verma's marksheet and email hr@acme.example",
                'expected' => 'mismatch',
                'doc' => ['type' => 'marksheet', 'number' => 'KU24-110907', 'name' => 'Rohan Verma', 'total' => 1630, 'cgpa' => 6.8],
            ],
            'in-sum-error' => [
                'title' => 'Subject marks do not add up to the printed total',
                'request' => "Verify Mohammed Faiz Khan's engineering marksheet, send the result to hr@buildco.example",
                'expected' => 'needs_review',
                'doc' => ['type' => 'marksheet', 'number' => 'DC23-300415', 'name' => 'Mohammed Faiz Khan', 'total' => 1728, 'subjects_total' => 1628, 'cgpa' => 7.2],
            ],
            'id-verified' => [
                'title' => 'Indonesian ijazah, request in Bahasa Indonesia',
                'request' => 'Tolong cek ijazah Siti Rahmawati dan kirim hasilnya ke hrd@majujaya.example',
                'expected' => 'verified',
                'doc' => ['type' => 'ijazah', 'number' => 'UNR-2023-0001842', 'name' => 'Siti Rahmawati', 'cgpa' => 3.62],
            ],
            'id-phone-photo' => [
                'title' => 'Ijazah photographed with a phone, tilted and soft',
                'request' => "Verify Dewi Lestari Putri's diploma and send the result to admissions@campus.example",
                'expected' => 'verified',
                'doc' => ['type' => 'ijazah', 'number' => 'UNR-2022-0001533', 'name' => 'Dewi Lestari Putri', 'cgpa' => 3.81, 'photo' => true],
            ],
            'id-not-found' => [
                'title' => 'Ijazah number not in the registry',
                'request' => "Verify Hendra Wijaya's ijazah and send the result to hr@acme.example",
                'expected' => 'needs_review',
                'doc' => ['type' => 'ijazah', 'number' => 'UNR-2021-0004411', 'name' => 'Hendra Wijaya', 'cgpa' => 3.55],
            ],
            'wrong-document' => [
                'title' => 'A shop receipt uploaded instead of a diploma',
                'request' => "Verify Budi Santoso's diploma and send the result to hr@acme.example",
                'expected' => 'needs_review',
                'doc' => ['type' => 'receipt'],
            ],
        ];
    }

    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    public static function file(string $key): string
    {
        return public_path("samples/{$key}.png");
    }

    /** Opens a case for a sample: its request text and a private copy of its document. */
    public static function createCase(string $key, string $source = 'sample'): Application
    {
        $sample = self::find($key) ?? abort(404);
        $case = Application::create(['request_text' => $sample['request'], 'source' => $source]);
        $path = "cases/{$case->uuid}/{$key}.png";
        Storage::put($path, file_get_contents(self::file($key)));
        $case->documents()->create(['path' => $path, 'original_name' => "{$key}.png", 'mime' => 'image/png', 'size' => Storage::size($path)]);

        return $case;
    }
}
