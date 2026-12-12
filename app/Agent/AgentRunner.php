<?php

namespace App\Agent;

use App\Models\AgentStep;
use App\Models\Application;
use App\Models\AuditLog;
use Throwable;

/**
 * Runs one verification case: Gemini makes a plan, then calls the tools below one by one.
 * Every plan, tool call, question and error is saved as an AgentStep so the user sees what happened and why.
 *
 * Safety rules enforced here in code (not left to the model):
 * - the verdict comes from Verifier, never from the model;
 * - an email can only go to an address the user wrote, and is only drafted, never sent;
 * - at most MAX_TOOL_CALLS tool calls; if the model stops early, complete() finishes the comparison with fixed steps;
 * - if Gemini is unavailable while planning, the standard procedure runs instead.
 */
class AgentRunner
{
    public const MAX_TOOL_CALLS = 14;

    public const MAX_REGISTRY_FAILURES = 3;

    private const SYSTEM = <<<'TXT'
        You are VeriDesk, an agent that verifies academic documents (Indian marksheets, Indonesian ijazah) for a verification officer.
        You act only through the tools. Rules:
        1. Follow your plan, and adapt when a tool result calls for it.
        2. Read every document with read_document before looking anything up.
        3. Look the document number up with lookup_registry. If it is not found, call search_registry_by_name.
           If a candidate's number differs from what you read by one or two characters, call ask_user: quote both numbers
           and ask whether to compare against that record. Never swap numbers silently.
        4. If the registry is unavailable (the system has already retried once), call ask_user with a yes/no question:
           "The registry is not answering. Should I try again?" On yes, look it up again. On no, call finish: there is
           nothing to compare with, so do not call compare_with_registry. Never invent registry data.
        5. Then call compare_with_registry. It computes the verdict with fixed rules. You never decide or change the verdict.
           If read_document says the document is not a university record (document_type school or other), skip the registry:
           call compare_with_registry at once (registry_number empty) so the reason is recorded.
        6. If the request asks for the result to be sent to someone, call draft_email with that exact address. It is only a draft:
           the user approves it. Never say you sent anything.
        7. Every tool call needs a short reason, one sentence, shown to the user.
        8. Finish with finish: two or three sentences for the user, in English, using only what the tools returned.
           Write for a person: call the verdict Verified, Needs review or Mismatch, and never mention IDs, tool names or field keys.
        TXT;

    private Application $case;

    private array $state;

    public function __construct(
        private Gemini $gemini,
        private DocumentReader $reader,
        private Registrar $registrar,
    ) {}

    /**
     * @param  string|null  $answer  the user's answer to the pending question, when resuming
     * @param  bool  $autoAnswer  evaluation mode: questions are answered with a fixed reply instead of waiting
     */
    public function run(Application $case, ?string $answer = null, bool $autoAnswer = false): void
    {
        $this->case = $case;
        $this->state = $case->agent_state ?? [];

        try {
            if (! $this->state) {
                $this->start();
            }

            if (($this->state['mode'] ?? 'agent') === 'standard') {
                $this->standardProcedure($answer, $autoAnswer);
            } else {
                $this->agentLoop($answer, $autoAnswer);
            }
        } catch (Throwable $e) {
            report($e);
            $this->step('error', null, 'Something went wrong, so the run stopped safely. Nothing was sent.', [], ['error' => $e->getMessage()], 'failed');
            $this->save(['status' => 'failed']);
            AuditLog::record('agent_failed', $case, ['error' => $e->getMessage()], 'agent');
        }
    }

    private function start(): void
    {
        $this->save(['status' => 'running', 'started_at' => now()]);
        AuditLog::record('agent_started', $this->case, [], 'agent');

        $docs = $this->case->documents->map(fn ($d) => "document_id {$d->id}: {$d->original_name} ({$d->mime})")->implode("\n");
        $request = "Request from the verification officer:\n\"{$this->case->request_text}\"\n\nUploaded documents:\n{$docs}";

        try {
            $plan = $this->gemini->json([['role' => 'user', 'parts' => [['text' => $request."\n\nMake a plan before acting."]]]], self::planSchema(), [
                'system' => self::SYSTEM."\nNow only plan: list the tools you expect to use, in order, each with why. Also extract the details asked for.",
            ]);
        } catch (GeminiUnavailable $e) {
            $this->state = ['mode' => 'standard', 'stage' => 'read', 'calls' => 0];
            $this->step('plan', null, 'The AI planner is unavailable, so I will follow the standard procedure: read, look up, compare, draft.', [], ['error' => $e->getMessage()], 'retried');
            $this->save(['model' => null]);

            return;
        }

        $email = $this->allowedEmail($plan['requester_email'] ?? '');
        $this->save([
            'applicant_name' => trim($plan['applicant_name'] ?? '') ?: null,
            'requester_email' => $plan['send_email'] ?? false ? $email : null,
            'reply_language' => ($plan['reply_language'] ?? 'en') === 'id' ? 'id' : 'en',
            'model' => $plan['_model'],
        ]);
        $this->step('plan', null, $plan['goal'] ?? null, [], ['steps' => $plan['steps'] ?? []]);

        $this->state = [
            'mode' => 'agent',
            'calls' => 0,
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $request]]],
                ['role' => 'model', 'parts' => [['text' => 'My plan: '.json_encode($plan['steps'] ?? [])]]],
                ['role' => 'user', 'parts' => [['text' => 'Go ahead. Use the tools one step at a time.']]],
            ],
        ];
    }

    private function agentLoop(?string $answer, bool $autoAnswer): void
    {
        if ($answer !== null && isset($this->state['pending'])) {
            $this->answerPending($answer);
            // "No" to retrying a registry that never answered ends the run here, in code: the model gets no further turn.
            if (($this->state['registry_failures'] ?? 0) > 0 && ! ($this->state['registry_answered'] ?? false) && ! preg_match('/^\s*(y|yes|ya|iya|ok|try)/i', $answer)) {
                $this->complete();

                return;
            }
        }

        while ($this->state['calls'] < self::MAX_TOOL_CALLS) {
            try {
                $result = $this->gemini->generate($this->state['contents'], ['system' => self::SYSTEM, 'tools' => [['functionDeclarations' => self::tools()]]]);
            } catch (GeminiUnavailable $e) {
                $this->step('message', null, 'The AI stopped answering, so I finished the remaining steps with the standard procedure.', [], ['error' => $e->getMessage()], 'retried');
                break;
            }

            $this->state['contents'][] = $result['content'];
            $calls = collect($result['content']['parts'] ?? [])->pluck('functionCall')->filter()->values();

            if ($calls->isEmpty()) {
                if ($result['text']) {
                    $this->step('message', null, $result['text']);
                }
                break;
            }

            $responses = [];
            $question = null;
            $finished = false;
            foreach ($calls as $call) {
                $this->state['calls']++;
                $name = $call['name'];
                $args = $call['args'] ?? [];

                if ($name === 'ask_user') {
                    $question = $call;

                    continue;
                }
                if ($name === 'finish') {
                    $this->step('message', 'finish', $args['summary'] ?? null);
                    $finished = true;
                    $responses[] = $this->functionResponse($call, ['ok' => true]);

                    continue;
                }

                $responses[] = $this->functionResponse($call, $this->callTool($name, $args));
            }

            if ($question) {
                if ($autoAnswer) {
                    $this->step('question', 'ask_user', $question['args']['reason'] ?? null, ['question' => $question['args']['question'] ?? ''], ['answer' => self::AUTO_ANSWER, 'answered_by' => 'evaluation']);
                    $responses[] = $this->functionResponse($question, ['answer' => self::AUTO_ANSWER]);
                } else {
                    $this->state['pending'] = ['call' => $question, 'responses' => $responses];

                    $this->pause($question['args']['question'] ?? 'Please confirm how to continue.', $question['args']['reason'] ?? null);

                    return;
                }
            }

            $this->state['contents'][] = ['role' => 'user', 'parts' => $responses];
            if ($finished) {
                break;
            }
        }

        $this->complete();
    }

    private const AUTO_ANSWER = 'Yes, compare against the closest registry record and flag the difference for review. If the registry is down, stop.';

    private function answerPending(string $answer): void
    {
        $pending = $this->state['pending'];
        unset($this->state['pending']);

        $step = $this->case->steps()->where('type', 'question')->whereNull('output')->latest('id')->first();
        $step?->update(['output' => ['answer' => $answer, 'answered_by' => 'user']]);
        AuditLog::record('question_answered', $this->case, ['question' => $this->case->pending_question, 'answer' => $answer]);

        $responses = $pending['responses'];
        $responses[] = $this->functionResponse($pending['call'], ['answer' => $answer]);
        $this->state['contents'][] = ['role' => 'user', 'parts' => $responses];
        if (isset($this->state['paused_at'])) {
            $this->state['waited_ms'] = ($this->state['waited_ms'] ?? 0) + (int) \Illuminate\Support\Carbon::parse($this->state['paused_at'])->diffInMilliseconds(now());
        }
        $this->save(['status' => 'running', 'pending_question' => null]);
    }

    private function pause(string $question, ?string $reason): void
    {
        $this->step('question', 'ask_user', $reason, ['question' => $question], null);
        $this->state['paused_at'] = now()->toIso8601ZuluString('millisecond');
        $this->save(['status' => 'awaiting_input', 'pending_question' => $question]);
        AuditLog::record('question_asked', $this->case, ['question' => $question], 'agent');
    }

    /** Runs one tool and returns what the model sees. Each call becomes a visible step. */
    private function callTool(string $name, array $args): array
    {
        $reason = $args['reason'] ?? null;
        unset($args['reason']);
        $started = microtime(true);

        try {
            [$output, $status] = match ($name) {
                'read_document' => [$this->readDocument((int) ($args['document_id'] ?? 0)), 'ok'],
                'lookup_registry' => $this->lookup($args['country'] ?? '', $args['document_number'] ?? ''),
                'search_registry_by_name' => $this->search($args['country'] ?? '', $args['full_name'] ?? ''),
                'compare_with_registry' => $this->compare((int) ($args['document_id'] ?? 0), $args['registry_number'] ?? ''),
                'draft_email' => $this->draftEmail($args['to'] ?? '', $args['language'] ?? null),
                default => [['error' => "Unknown tool {$name}."], 'failed'],
            };
        } catch (GeminiUnavailable $e) {
            [$output, $status] = [['error' => 'ai_unavailable', 'message' => 'Could not read the document right now: '.$e->getMessage()], 'failed'];
        }

        $this->step('tool', $name, $reason, $args, $output, $status, (int) ((microtime(true) - $started) * 1000));

        return $output;
    }

    private function readDocument(int $id): array
    {
        $doc = $this->case->documents->firstWhere('id', $id) ?? $this->case->documents->first();
        $reading = $this->reader->read($doc);
        $this->state['readings'][$doc->id] = $reading;

        if (! $this->case->applicant_name && isset($reading['fields']['full_name'])) {
            $this->save(['applicant_name' => ucwords(strtolower($reading['fields']['full_name']['value']))]);
        }
        if (in_array($reading['country'], ['IN', 'ID'], true)) {
            $this->save(['country' => $reading['country']]);
        }

        return [
            'document_id' => $doc->id,
            'document_type' => $reading['document_type'],
            'country' => $reading['country'],
            'fields' => collect($reading['fields'])->map(fn ($f) => $f['value'].' (confidence '.$f['confidence'].')')->all(),
            'self_check_issues' => array_column($reading['self_checks'], 'message'),
        ];
    }

    /** @return array{0: array, 1: string} */
    private function lookup(string $country, string $number): array
    {
        try {
            $record = $this->registryCall(fn () => $this->registrar->lookup($country, $number));
        } catch (RegistryUnavailable $e) {
            return $this->registryDown($e);
        }

        $this->state['registry_answered'] = true;
        if ($record) {
            $this->state['records'][$record['number']] = $record;

            return [['found' => true, 'record' => $record], 'ok'];
        }

        return [['found' => false, 'message' => "No graduate with number {$number} in the {$country} registry."], 'ok'];
    }

    /** @return array{0: array, 1: string} */
    private function search(string $country, string $name): array
    {
        $this->state['searched'] = true;
        try {
            $candidates = $this->registryCall(fn () => $this->registrar->search($country, $name));
        } catch (RegistryUnavailable $e) {
            return $this->registryDown($e);
        }

        $this->state['registry_answered'] = true;

        return [['candidates' => $candidates], 'ok'];
    }

    /** One automatic retry, so a short hiccup does not bother the user. */
    private function registryCall(callable $call): mixed
    {
        try {
            return $call();
        } catch (RegistryUnavailable $e) {
            $this->step('tool', 'retry', 'The registrar did not answer; waiting two seconds and trying once more.', [], ['error' => $e->getMessage()], 'retried');
            sleep(2);

            return $call();
        }
    }

    /** @return array{0: array, 1: string} */
    private function registryDown(RegistryUnavailable $e): array
    {
        $this->state['registry_failures'] = ($this->state['registry_failures'] ?? 0) + 1;
        if ($this->state['registry_failures'] >= self::MAX_REGISTRY_FAILURES) {
            $this->state['calls'] = self::MAX_TOOL_CALLS; // stop cleanly instead of looping on a dead service
        }

        return [['error' => 'registry_unavailable', 'message' => $e->getMessage()], 'failed'];
    }

    /** @return array{0: array, 1: string} */
    private function compare(int $documentId, string $registryNumber): array
    {
        $reading = $this->state['readings'][$documentId] ?? collect($this->state['readings'] ?? [])->first();
        if (! $reading) {
            return [['error' => 'Read the document first.'], 'failed'];
        }

        // A registry that never answered says nothing about the document: "no record" must not turn into a Mismatch.
        if (! in_array($reading['document_type'] ?? null, ['other', 'school'], true) && ! ($this->state['registry_answered'] ?? false) && ($this->state['registry_failures'] ?? 0) > 0) {
            return [['error' => 'registry_unavailable', 'message' => 'The registry never answered, so there is nothing to compare with. No verdict was given.'], 'failed'];
        }

        $record = $registryNumber !== '' ? ($this->state['records'][$registryNumber] ?? null) : null;
        if ($registryNumber !== '' && ! $record) {
            try {
                $record = $this->registrar->lookup($this->case->country ?? $reading['country'], $registryNumber);
            } catch (RegistryUnavailable $e) {
                return $this->registryDown($e);
            }
        }

        $result = Verifier::verify($this->case, $reading, $record, [
            'requested_name' => $this->case->applicant_name !== null && ! $this->nameCameFromDocument() ? $this->case->applicant_name : null,
            'searched' => $this->state['searched'] ?? false,
        ]);
        $this->state['compared'] = true;

        return [$result + ['checks' => $this->case->checks()->get(['field', 'result', 'reason'])->toArray()], 'ok'];
    }

    /** @return array{0: array, 1: string} */
    private function draftEmail(string $to, ?string $language): array
    {
        if (! ($this->state['compared'] ?? false)) {
            return [['error' => 'Compare with the registry first, so the email has a result to report.'], 'failed'];
        }
        if (! $email = $this->allowedEmail($to)) {
            return [['error' => "I can only write to an address the user gave in the request, not {$to}."], 'failed'];
        }

        // A request written in Indonesian gets an Indonesian reply, whatever language the model picks.
        $indonesian = preg_match('/\b(tolong|mohon|cek|periksa|kirim|kirimkan|hasilnya|sudah|apakah)\b/i', $this->case->request_text);
        $draft = EmailDrafter::draft($this->case->fresh(), $email, $indonesian ? 'id' : ($language ?? $this->case->reply_language));
        $this->save(['requester_email' => $email]);

        return [['draft_id' => $draft->id, 'status' => 'Saved as a draft. It is sent only after the user approves it.'], 'ok'];
    }

    /** The standard procedure: the same tools in a fixed order, used when the AI planner is unavailable. */
    private function standardProcedure(?string $answer, bool $autoAnswer): void
    {
        $reading = collect($this->case->documents)->map(fn ($d) => $this->callTool('read_document', ['document_id' => $d->id, 'reason' => 'Standard procedure: read the document.']))->first();
        $country = in_array($reading['country'] ?? '', ['IN', 'ID'], true) ? $reading['country'] : 'IN';
        $number = preg_replace('/ \(confidence.*$/', '', $reading['fields']['document_number'] ?? '');

        $registryNumber = '';
        if ($number) {
            $found = $this->callTool('lookup_registry', ['country' => $country, 'document_number' => $number, 'reason' => 'Standard procedure: look the number up.']);
            if ($found['found'] ?? false) {
                $registryNumber = $found['record']['number'];
            } elseif (! isset($found['error'])) {
                $name = preg_replace('/ \(confidence.*$/', '', $reading['fields']['full_name'] ?? '');
                $hits = $name ? ($this->callTool('search_registry_by_name', ['country' => $country, 'full_name' => $name, 'reason' => 'Standard procedure: number not found, search by name.'])['candidates'] ?? []) : [];
                if ($hits && ($autoAnswer || preg_match('/^\s*(y|yes|ya|iya|ok)/i', (string) $answer))) {
                    $registryNumber = $hits[0]['number'];
                    $this->callTool('lookup_registry', ['country' => $country, 'document_number' => $registryNumber, 'reason' => 'Standard procedure: fetch the closest record by name.']);
                }
            }
        }

        $this->callTool('compare_with_registry', ['document_id' => $this->case->documents->first()->id, 'registry_number' => $registryNumber, 'reason' => 'Standard procedure: compare field by field.']);
        if ($email = $this->allowedEmail($this->case->request_text)) {
            $this->callTool('draft_email', ['to' => $email, 'reason' => 'Standard procedure: draft the result email for approval.']);
        }

        $this->complete();
    }

    /** Makes sure the job is finished even if the model stopped early, then sets the final status. */
    private function complete(): void
    {
        // The AI stopped after reading but before asking the registry: finish with the standard procedure, which asks it.
        // Not after a registry failure: then the officer may have said "stop", and that answer stands.
        if (! ($this->state['compared'] ?? false) && ($this->state['readings'] ?? []) && empty($this->state['records'])
            && ($this->state['registry_failures'] ?? 0) === 0 && ! ($this->state['fallback_ran'] ?? false)) {
            $this->state['fallback_ran'] = true;
            $this->standardProcedure(null, false);

            return;
        }

        if (! ($this->state['compared'] ?? false) && ($this->state['readings'] ?? []) && ($this->state['registry_answered'] ?? false)
            && ($this->state['registry_failures'] ?? 0) < self::MAX_REGISTRY_FAILURES) {
            $doc = array_key_first($this->state['readings']);
            $number = collect($this->state['records'] ?? [])->keys()->first() ?? '';
            $this->callTool('compare_with_registry', ['document_id' => $doc, 'registry_number' => $number, 'reason' => 'The agent stopped before comparing, so VeriDesk ran the comparison with its fixed rules.']);
        }

        $stopped = ($this->state['registry_failures'] ?? 0) >= self::MAX_REGISTRY_FAILURES || ! ($this->state['compared'] ?? false);
        if ($stopped) {
            $this->step('message', null, 'Stopped without a result: the registry or the AI was unavailable. Nothing was sent. Try again later.', [], null, 'failed');
        }

        $draft = $this->case->emails()->where('status', 'draft')->exists();
        $finished = now();
        $this->save([
            'status' => $stopped ? 'failed' : ($draft ? 'awaiting_confirmation' : 'completed'),
            'finished_at' => $finished,
            'duration_ms' => $this->case->started_at ? max(0, (int) $this->case->started_at->diffInMilliseconds($finished) - ($this->state['waited_ms'] ?? 0)) : null,
        ]);
        AuditLog::record('agent_finished', $this->case, ['verdict' => $this->case->verdict, 'tool_calls' => $this->state['calls'] ?? 0], 'agent');
    }

    private function nameCameFromDocument(): bool
    {
        // When the request did not name anyone, applicant_name is copied from the document and proves nothing.
        return ! str_contains(strtolower($this->case->request_text), strtolower(explode(' ', (string) $this->case->applicant_name)[0]));
    }

    /** Only an address the user typed into the request may receive anything. */
    private function allowedEmail(string $text): ?string
    {
        preg_match('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', $text, $m);
        $email = $m[0] ?? null;

        return $email && stripos($this->case->request_text, $email) !== false ? strtolower($email) : null;
    }

    private function functionResponse(array $call, array $output): array
    {
        return ['functionResponse' => array_filter(['name' => $call['name'], 'id' => $call['id'] ?? null, 'response' => $output])];
    }

    private function step(string $type, ?string $tool, ?string $reason, array $input = [], ?array $output = null, string $status = 'ok', ?int $ms = null): AgentStep
    {
        return $this->case->steps()->create([
            'position' => ($this->case->steps()->max('position') ?? 0) + 1,
            'type' => $type,
            'tool' => $tool,
            'reason' => $reason,
            'input' => $input ?: null,
            'output' => $output,
            'status' => $status,
            'duration_ms' => $ms,
        ]);
    }

    private function save(array $attributes = []): void
    {
        $this->case->fill($attributes + ['agent_state' => $this->state ?? []])->save();
    }

    private static function planSchema(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'goal' => ['type' => 'STRING', 'description' => 'One sentence: what you will do for the user.'],
                'applicant_name' => ['type' => 'STRING', 'description' => 'Person named in the request, empty if none.'],
                'requester_email' => ['type' => 'STRING', 'description' => 'Address the result should go to, empty if none.'],
                'send_email' => ['type' => 'BOOLEAN'],
                'reply_language' => ['type' => 'STRING', 'enum' => ['en', 'id'], 'description' => 'Language of the request.'],
                'steps' => ['type' => 'ARRAY', 'items' => [
                    'type' => 'OBJECT',
                    'properties' => ['tool' => ['type' => 'STRING'], 'why' => ['type' => 'STRING']],
                    'required' => ['tool', 'why'],
                ]],
            ],
            'required' => ['goal', 'applicant_name', 'requester_email', 'send_email', 'reply_language', 'steps'],
        ];
    }

    public static function tools(): array
    {
        $reason = ['type' => 'STRING', 'description' => 'One sentence, shown to the user: why this step.'];
        $country = ['type' => 'STRING', 'enum' => ['IN', 'ID']];

        return [
            ['name' => 'read_document', 'description' => 'Read an uploaded document with vision and return the fields, with confidence and code self-check issues.',
                'parameters' => ['type' => 'OBJECT', 'properties' => ['document_id' => ['type' => 'INTEGER'], 'reason' => $reason], 'required' => ['document_id', 'reason']]],
            ['name' => 'lookup_registry', 'description' => 'Look a document number up in the university registrar (HTTP API).',
                'parameters' => ['type' => 'OBJECT', 'properties' => ['country' => $country, 'document_number' => ['type' => 'STRING'], 'reason' => $reason], 'required' => ['country', 'document_number', 'reason']]],
            ['name' => 'search_registry_by_name', 'description' => 'Find registry records with a similar name, when a number is not found.',
                'parameters' => ['type' => 'OBJECT', 'properties' => ['country' => $country, 'full_name' => ['type' => 'STRING'], 'reason' => $reason], 'required' => ['country', 'full_name', 'reason']]],
            ['name' => 'ask_user', 'description' => 'Ask the verification officer a question and wait for the answer.',
                'parameters' => ['type' => 'OBJECT', 'properties' => ['question' => ['type' => 'STRING'], 'reason' => $reason], 'required' => ['question', 'reason']]],
            ['name' => 'compare_with_registry', 'description' => 'Compare the document with a registry record field by field. Returns the verdict, decided by fixed rules.',
                'parameters' => ['type' => 'OBJECT', 'properties' => ['document_id' => ['type' => 'INTEGER'], 'registry_number' => ['type' => 'STRING', 'description' => 'Empty if no record was found.'], 'reason' => $reason], 'required' => ['document_id', 'registry_number', 'reason']]],
            ['name' => 'draft_email', 'description' => 'Draft the result email. It waits for the user to approve it; it is not sent.',
                'parameters' => ['type' => 'OBJECT', 'properties' => ['to' => ['type' => 'STRING'], 'language' => ['type' => 'STRING', 'enum' => ['en', 'id']], 'reason' => $reason], 'required' => ['to', 'reason']]],
            ['name' => 'finish', 'description' => 'End the run with a short summary for the user.',
                'parameters' => ['type' => 'OBJECT', 'properties' => ['summary' => ['type' => 'STRING'], 'reason' => $reason], 'required' => ['summary']]],
        ];
    }
}
