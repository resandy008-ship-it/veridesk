@php
    $verdictStyle = ['verified' => 'bg-emerald-100 text-emerald-800', 'needs_review' => 'bg-amber-100 text-amber-800', 'mismatch' => 'bg-red-100 text-red-800'];
    $verdictLabel = ['verified' => 'Verified', 'needs_review' => 'Needs review', 'mismatch' => 'Mismatch'];
    $resultStyle = ['pass' => 'text-emerald-700', 'warn' => 'text-amber-700', 'fail' => 'text-red-700'];
    $toolLabel = ['read_document' => 'Read document', 'lookup_registry' => 'Look up registry', 'search_registry_by_name' => 'Search registry by name',
        'compare_with_registry' => 'Compare with registry', 'draft_email' => 'Draft email', 'ask_user' => 'Ask you', 'finish' => 'Summary', 'retry' => 'Retry'];
@endphp
<div @if ($working) wire:poll.1500ms @endif>
    <p class="text-sm text-slate-500">Case {{ $case->uuid }}</p>
    <h1 class="mt-1 text-2xl font-semibold tracking-tight">“{{ $case->request_text }}”</h1>

    <div class="mt-4 flex flex-wrap items-center gap-3 text-sm">
        <span class="rounded-full bg-slate-100 px-3 py-1 font-medium text-slate-700">
            @if ($working)<span class="mr-1 inline-block h-2 w-2 animate-pulse rounded-full bg-teal-500"></span>@endif
            {{ ['queued' => 'Waiting to start', 'running' => 'Agent working', 'awaiting_input' => 'Waiting for your answer',
                'awaiting_confirmation' => 'Waiting for your approval', 'completed' => 'Done', 'failed' => 'Stopped'][$case->status] ?? $case->status }}
        </span>
        @if ($case->verdict)
            <span class="rounded-full px-3 py-1 font-semibold {{ $verdictStyle[$case->verdict] }}">{{ $verdictLabel[$case->verdict] }}</span>
        @endif
        @if ($case->duration_ms)
            <span class="text-slate-500">Agent time {{ number_format($case->duration_ms / 1000, 1) }} s</span>
        @endif
        @if ($case->status === 'failed')
            <button wire:click="retry" class="rounded-lg border border-slate-300 px-3 py-1 hover:bg-slate-100">Try again</button>
        @endif
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-5">
        <div class="space-y-8 lg:col-span-3">
            @if ($plan)
                <section>
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Plan</h2>
                    <div class="mt-3 rounded-xl border border-slate-200 bg-white p-4 text-sm">
                        @if ($plan->reason)<p class="font-medium">{{ $plan->reason }}</p>@endif
                        <ol class="mt-2 list-decimal space-y-1 pl-5 text-slate-600">
                            @foreach ($plan->output['steps'] ?? [] as $s)
                                <li><span class="font-medium text-slate-800">{{ $toolLabel[$s['tool']] ?? $s['tool'] }}</span>: {{ $s['why'] }}</li>
                            @endforeach
                        </ol>
                    </div>
                </section>
            @endif

            <section>
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">What the agent did</h2>
                <ol class="mt-3 space-y-2">
                    @foreach ($case->steps->where('type', '!=', 'plan') as $step)
                        <li class="rounded-xl border bg-white p-3 text-sm {{ $step->status === 'failed' ? 'border-red-200' : ($step->status === 'retried' ? 'border-amber-200' : 'border-slate-200') }}">
                            <div class="flex items-start justify-between gap-3">
                                <p>
                                    <span class="font-medium">{{ $toolLabel[$step->tool] ?? ucfirst($step->type) }}</span>
                                    @if ($step->status !== 'ok')<span class="ml-1 text-xs {{ $step->status === 'failed' ? 'text-red-600' : 'text-amber-600' }}">{{ $step->status }}</span>@endif
                                </p>
                                @if ($step->duration_ms)<span class="shrink-0 text-xs text-slate-400">{{ number_format($step->duration_ms / 1000, 1) }} s</span>@endif
                            </div>
                            @if ($step->reason)<p class="mt-1 text-slate-600">{{ $step->reason }}</p>@endif
                            @if ($step->type === 'question')
                                <p class="mt-2 rounded-lg bg-amber-50 p-2 text-amber-900">{{ $step->input['question'] ?? '' }}</p>
                                @if ($step->output)<p class="mt-1 text-slate-600">Answer ({{ $step->output['answered_by'] ?? 'user' }}): {{ $step->output['answer'] }}</p>@endif
                            @endif
                            @if ($step->type === 'tool' && $step->output)
                                <details class="mt-1 text-xs text-slate-500">
                                    <summary class="cursor-pointer">Details</summary>
                                    <pre class="mt-1 max-h-60 overflow-auto whitespace-pre-wrap rounded bg-slate-50 p-2">{{ json_encode(['input' => $step->input, 'output' => $step->output], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                </details>
                            @endif
                        </li>
                    @endforeach
                    @if ($working)
                        <li class="rounded-xl border border-dashed border-slate-300 p-3 text-sm text-slate-500">Working on the next step…</li>
                    @endif
                </ol>
            </section>

            @if ($case->status === 'awaiting_input')
                <section class="rounded-xl border-2 border-amber-300 bg-amber-50 p-4">
                    <h2 class="font-semibold text-amber-900">The agent needs your answer</h2>
                    <p class="mt-1 text-amber-900">{{ $case->pending_question }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button wire:click="answerQuestion('Yes')" class="rounded-lg bg-amber-600 px-4 py-2 text-white hover:bg-amber-700">Yes</button>
                        <button wire:click="answerQuestion('No')" class="rounded-lg border border-amber-600 px-4 py-2 text-amber-800 hover:bg-amber-100">No</button>
                    </div>
                    <form wire:submit="answerQuestion" class="mt-3 flex gap-2">
                        <input wire:model="answer" maxlength="500" placeholder="Or type an answer…" class="flex-1 rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm">
                        <button class="rounded-lg border border-amber-600 px-4 py-2 text-sm text-amber-800">Send</button>
                    </form>
                </section>
            @endif
        </div>

        <div class="space-y-8 lg:col-span-2">
            <section>
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Document</h2>
                @foreach ($case->documents as $doc)
                    @if (str_starts_with($doc->mime, 'image/'))
                        <a href="{{ route('documents.show', [$case, $doc]) }}" target="_blank">
                            <img src="{{ route('documents.show', [$case, $doc]) }}" alt="{{ $doc->original_name }}" class="mt-3 w-full rounded-xl border border-slate-200 bg-white">
                        </a>
                    @else
                        <a href="{{ route('documents.show', [$case, $doc]) }}" target="_blank" class="mt-3 block rounded-xl border border-slate-200 bg-white p-3 text-sm text-teal-700">{{ $doc->original_name }}</a>
                    @endif
                @endforeach
            </section>
        </div>
    </div>

    @if ($case->checks->isNotEmpty())
        <section class="mt-8">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Checks (decided by fixed rules, not by the AI)</h2>
            <div class="mt-3 overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr><th class="px-3 py-2">Check</th><th class="px-3 py-2">On the document</th><th class="px-3 py-2">In the registry</th><th class="px-3 py-2">Result</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($case->checks as $check)
                            <tr class="align-top">
                                <td class="px-3 py-2 font-medium">{{ str_replace('_', ' ', $check->field) }}</td>
                                <td class="px-3 py-2">
                                    {{ $check->document_value ?? '-' }}
                                    @if ($check->confidence !== null && $check->confidence < 0.9)<span class="text-xs text-amber-700">({{ round($check->confidence * 100) }}% sure)</span>@endif
                                    @if ($check->source_snippet)<p class="text-xs text-slate-400">“{{ \Illuminate\Support\Str::limit($check->source_snippet, 80) }}”</p>@endif
                                </td>
                                <td class="px-3 py-2">{{ $check->registry_value ?? '-' }}</td>
                                <td class="px-3 py-2 {{ $resultStyle[$check->result] }}"><span class="font-semibold uppercase">{{ $check->result }}</span> {{ $check->reason }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($draft)
        <section class="mt-8 rounded-xl border-2 border-teal-300 bg-white p-5">
            <h2 class="font-semibold">Email ready, waiting for your approval</h2>
            <p class="mt-1 text-sm text-slate-500">Nothing has been sent. Read it, then approve or discard.</p>
            <dl class="mt-4 text-sm">
                <div class="flex gap-2"><dt class="w-16 text-slate-500">To</dt><dd class="font-medium">{{ $draft->to }}</dd></div>
                <div class="flex gap-2"><dt class="w-16 text-slate-500">Subject</dt><dd class="font-medium">{{ $draft->subject }}</dd></div>
            </dl>
            <pre class="mt-3 whitespace-pre-wrap rounded-lg bg-slate-50 p-3 font-sans text-sm">{{ $draft->body }}</pre>
            <div class="mt-4 flex gap-2">
                <button wire:click="approveEmail({{ $draft->id }})" wire:confirm="Send this email to {{ $draft->to }}? This cannot be undone."
                        class="rounded-lg bg-teal-600 px-5 py-2 font-medium text-white hover:bg-teal-700">Approve and send</button>
                <button wire:click="discardEmail({{ $draft->id }})" class="rounded-lg border border-slate-300 px-5 py-2 hover:bg-slate-100">Discard</button>
            </div>
        </section>
    @elseif ($sent)
        <p class="mt-8 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
            Sent to {{ $sent->to }} {{ $sent->approved_at->diffForHumans() }}, after your approval. (Demo: emails go to the server log, not a real inbox.)
        </p>
    @endif
</div>
