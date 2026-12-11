<?php

namespace App\Agent;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Thin client for the Gemini generateContent API.
 * On overload, rate limits or timeouts it retries once, then falls back to the lighter model.
 */
class Gemini
{
    public function __construct(
        private ?string $key = null,
        private ?string $model = null,
        private ?string $fallbackModel = null,
    ) {
        $this->key ??= config('services.gemini.key');
        $this->model ??= config('services.gemini.model');
        $this->fallbackModel ??= config('services.gemini.fallback_model');
    }

    /**
     * @return array{content: array, text: string, model: string}
     */
    public function generate(array $contents, array $options = []): array
    {
        if (! $this->key) {
            throw new GeminiUnavailable('No Gemini API key configured.');
        }

        $body = array_filter([
            'contents' => $contents,
            'systemInstruction' => isset($options['system']) ? ['parts' => [['text' => $options['system']]]] : null,
            'tools' => $options['tools'] ?? null,
            'generationConfig' => array_filter([
                'temperature' => $options['temperature'] ?? 0.2,
                'responseMimeType' => isset($options['schema']) ? 'application/json' : null,
                'responseSchema' => $options['schema'] ?? null,
                'thinkingConfig' => ['thinkingLevel' => $options['thinking'] ?? 'low'], // keeps answers within seconds
            ], fn ($v) => $v !== null),
        ], fn ($v) => $v !== null);

        $errors = [];
        foreach ([$this->model, $this->model, $this->fallbackModel] as $attempt => $model) {
            try {
                $response = Http::withHeaders(['x-goog-api-key' => $this->key])
                    ->timeout($options['timeout'] ?? 45)
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", $body);
            } catch (ConnectionException $e) {
                $errors[] = "{$model}: timeout";

                continue;
            }

            if ($response->successful()) {
                $content = $response->json('candidates.0.content') ?? ['role' => 'model', 'parts' => []];
                $text = collect($content['parts'] ?? [])->pluck('text')->filter()->implode('');

                return ['content' => $content, 'text' => $text, 'model' => $model];
            }

            $errors[] = "{$model}: HTTP {$response->status()}";
            if (! in_array($response->status(), [429, 500, 502, 503, 504], true)) {
                break; // a bad request will not get better by retrying
            }
            if ($attempt === 0) {
                usleep(1_500_000);
            }
        }

        throw new GeminiUnavailable('Gemini did not answer: '.implode(', ', $errors));
    }

    /** Asks for JSON that follows $schema and decodes it. */
    public function json(array $contents, array $schema, array $options = []): array
    {
        $result = $this->generate($contents, $options + ['schema' => $schema]);
        $data = json_decode($result['text'], true);

        if (! is_array($data)) {
            throw new GeminiUnavailable('Gemini returned something that is not valid JSON.');
        }

        return $data + ['_model' => $result['model']];
    }
}
