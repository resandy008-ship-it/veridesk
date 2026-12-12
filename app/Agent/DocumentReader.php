<?php

namespace App\Agent;

use App\Models\Document;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Reads one uploaded document with Gemini vision, then checks the result with plain code.
 * Gemini only transcribes. It never decides whether the document is genuine.
 */
class DocumentReader
{
    public const FIELDS = ['full_name', 'document_number', 'institution', 'program', 'date_of_birth', 'graduation_year',
        'gpa', 'gpa_scale', 'total_marks', 'max_marks', 'percentage', 'status_text'];

    private const VERSION = 'v2'; // bump when the prompt or schema changes, so cached readings are refreshed

    private const PROMPT = <<<'TXT'
        You transcribe academic documents (Indian marksheets, Indonesian ijazah, transcripts) for a verification desk.
        Rules:
        - Copy values exactly as printed. Never fix, guess or complete a value. If a character is unclear, copy what you see and lower the confidence.
        - Exceptions: write date_of_birth as YYYY-MM-DD and graduation_year as a 4-digit year.
        - gpa is the CGPA or IPK as printed (keep a decimal comma if there is one); gpa_scale is its maximum (10 or 4).
        - total_marks and max_marks: the grand total and its maximum, digits only.
        - source_text: the exact words on the document the value was read from.
        - confidence: 0 to 1, how sure you are that you read the value correctly.
        - Leave out fields that are not on the document.
        - document_type "school" for school-level certificates (SMA/SMK/MA ijazah, SKHUN, Class 10 or 12 marksheets). Only university or college records are marksheet, diploma or transcript.
        - document_type "other" for anything that is not an academic record (receipts, IDs, letters).
        - issues: anything a careful clerk would notice (blur, cropping, corrections, a missing seal). Empty list if none.
        TXT;

    public function __construct(private Gemini $gemini) {}

    /** @return array{document_type: string, country: string, legible: bool, fields: array, subjects: array, issues: array, self_checks: array, model: string, cached: bool} */
    public function read(Document $document): array
    {
        $bytes = Storage::get($document->path);
        $key = 'read:'.self::VERSION.':'.hash('sha256', $bytes);
        $cached = Cache::has($key);

        $raw = $cached ? Cache::get($key) : $this->ask($bytes, $document->mime);
        if (! $cached) {
            Cache::forever($key, $raw);
        }

        $fields = [];
        foreach ($raw['fields'] ?? [] as $f) {
            if (in_array($f['key'] ?? null, self::FIELDS, true) && trim((string) ($f['value'] ?? '')) !== '') {
                $fields[$f['key']] = ['value' => trim($f['value']), 'confidence' => (float) ($f['confidence'] ?? 0), 'source' => $f['source_text'] ?? null];
            }
        }

        $result = [
            'document_type' => $raw['document_type'] ?? 'other',
            'country' => $raw['country'] ?? 'unknown',
            'legible' => (bool) ($raw['legible'] ?? false),
            'fields' => $fields,
            'subjects' => $raw['subject_marks'] ?? [],
            'issues' => $raw['issues'] ?? [],
            'model' => $raw['_model'] ?? 'cache',
            'cached' => $cached,
        ];
        $result['self_checks'] = SelfCheck::run($result);

        $document->update(['kind' => $result['document_type'], 'extracted' => $result]);

        return $result;
    }

    private function ask(string $bytes, string $mime): array
    {
        $text = ['type' => 'STRING'];

        return $this->gemini->json([[
            'role' => 'user',
            'parts' => [
                ['inlineData' => ['mimeType' => $mime, 'data' => base64_encode($bytes)]],
                ['text' => 'Transcribe this document.'],
            ],
        ]], [
            'type' => 'OBJECT',
            'properties' => [
                'document_type' => ['type' => 'STRING', 'enum' => ['marksheet', 'diploma', 'transcript', 'school', 'other']],
                'country' => ['type' => 'STRING', 'enum' => ['IN', 'ID', 'unknown']],
                'language' => $text,
                'legible' => ['type' => 'BOOLEAN'],
                'fields' => ['type' => 'ARRAY', 'items' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'key' => ['type' => 'STRING', 'enum' => self::FIELDS],
                        'value' => $text,
                        'source_text' => $text,
                        'confidence' => ['type' => 'NUMBER'],
                    ],
                    'required' => ['key', 'value', 'confidence'],
                ]],
                'subject_marks' => ['type' => 'ARRAY', 'items' => [
                    'type' => 'OBJECT',
                    'properties' => ['subject' => $text, 'marks' => ['type' => 'NUMBER'], 'max' => ['type' => 'NUMBER']],
                    'required' => ['subject', 'marks'],
                ]],
                'issues' => ['type' => 'ARRAY', 'items' => $text],
            ],
            'required' => ['document_type', 'country', 'legible', 'fields', 'issues'],
        ], ['system' => self::PROMPT, 'temperature' => 0]);
    }
}
