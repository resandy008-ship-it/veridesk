@php
    $verdictStyle = ['verified' => 'bg-emerald-100 text-emerald-800 ring-1 ring-emerald-300', 'needs_review' => 'bg-amber-100 text-amber-900 ring-1 ring-amber-300', 'mismatch' => 'bg-rose-100 text-rose-800 ring-1 ring-rose-300'];
    $verdictBar = ['verified' => 'border-t-emerald-500', 'needs_review' => 'border-t-amber-500', 'mismatch' => 'border-t-rose-500'];
    $verdictLabel = ['verified' => 'Verified', 'needs_review' => 'Needs review', 'mismatch' => 'Mismatch'];
    $resultStyle = ['pass' => 'text-emerald-700', 'warn' => 'text-amber-700', 'fail' => 'text-rose-700'];
    $resultBadge = ['pass' => 'bg-emerald-100 text-emerald-800', 'warn' => 'bg-amber-100 text-amber-900', 'fail' => 'bg-rose-100 text-rose-800'];
    $toolLabel = ['read_document' => 'Read document', 'lookup_registry' => 'Look up registry', 'search_registry_by_name' => 'Search registry by name',
        'compare_with_registry' => 'Compare with registry', 'draft_email' => 'Draft email', 'ask_user' => 'Ask you', 'finish' => 'Summary', 'retry' => 'Retry'];
    // Timeline dot per step: [circle classes, svg path]
    $dot = [
        'ok' => ['bg-teal-700 text-white', 'M5 12l5 5 9-10'],
        'failed' => ['bg-rose-600 text-white', 'M6 6l12 12M18 6L6 18'],
        'retried' => ['bg-amber-500 text-white', 'M4 12a8 8 0 0114-5.3L20 9M20 4v5h-5M20 12a8 8 0 01-14 5.3L4 15M4 20v-5h5'],
        'question' => ['bg-amber-500 text-white', 'M9 9a3 3 0 115 2.2c-1 .8-2 1.5-2 2.8M12 18h.01'],
    ];
@endphp
<div @if ($working) wire:poll.1500ms @endif>
    <header class="card border-t-4 {{ $verdictBar[$case->verdict] ?? 'border-t-teal-600' }} p-4 sm:p-6">
        <p class="break-all font-mono text-xs text-slate-500">Case {{ $case->uuid }}</p>
        <h1 class="mt-2 text-lg font-semibold tracking-tight wrap-anywhere sm:text-2xl">“{{ $case->request_text }}”</h1>

        <div class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-2 text-sm">
            <span class="rounded-full bg-slate-100 px-3 py-1 font-medium text-slate-700">
                @if ($working)<span class="mr-1 inline-block h-2 w-2 animate-pulse rounded-full bg-teal-500"></span>@endif
                {{ ['queued' => 'Waiting to start', 'running' => 'Agent working', 'awaiting_input' => 'Waiting for your answer',
                    'awaiting_confirmation' => 'Waiting for your approval', 'completed' => 'Done', 'failed' => 'Stopped'][$case->status] ?? $case->status }}
            </span>
            @if ($case->verdict)
                <span class="rounded-full px-3 py-1 font-semibold {{ $verdictStyle[$case->verdict] }}">{{ $verdictLabel[$case->verdict] }}</span>
            @endif
            @if ($case->verdict && ! $working)
                <span class="rounded-full px-3 py-1 font-medium {{ in_array($case->decision, ['rejected', 'reupload_requested'], true) ? 'bg-rose-100 text-rose-800' : ($case->decision ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600') }}">
                    Reviewer: {{ ['approved' => 'approved', 'rejected' => 'rejected', 'reupload_requested' => 'new upload requested'][$case->decision] ?? 'waiting' }}
                </span>
            @endif
            @if ($case->duration_ms)
                <span class="text-slate-500">Agent time {{ number_format($case->duration_ms / 1000, 1) }} s</span>
            @endif
            @if ($case->status === 'failed' || $stuck)
                @if ($stuck)<span class="text-amber-800">No progress for 5 minutes.</span>@endif
                <button wire:click="retry" class="btn btn-ghost px-4">Try again</button>
            @endif
        </div>
    </header>

    @if ($case->status === 'awaiting_input')
        <section class="mt-6 rounded-2xl border-2 border-amber-300 bg-amber-50 p-4 sm:p-5">
            <h2 class="font-semibold text-amber-900">The agent needs your answer</h2>
            <p class="mt-1 text-amber-900 wrap-anywhere">{{ $case->pending_question }}</p>
            <div class="mt-4 grid grid-cols-2 gap-2 sm:flex">
                <button wire:click="answerQuestion('Yes')" class="btn bg-amber-700 text-base text-white hover:bg-amber-800 sm:px-8">Yes</button>
                <button wire:click="answerQuestion('No')" class="btn border border-amber-700 bg-white text-base text-amber-900 hover:bg-amber-100 sm:px-8">No</button>
            </div>
            <form wire:submit="answerQuestion" class="mt-3 flex gap-2">
                <input wire:model="answer" maxlength="500" placeholder="Or type an answer…" aria-label="Your answer" class="min-h-11 min-w-0 flex-1 rounded-lg border border-amber-300 bg-white px-3 py-2 text-base">
                <button class="btn border border-amber-700 bg-white text-amber-900 hover:bg-amber-100">Send</button>
            </form>
        </section>
    @endif

    {{-- DOM order is the laptop layout. Below lg, order-* shows: document, checks, email, then plan and steps. --}}
    <div class="mt-6 flex flex-col gap-8 lg:mt-8 lg:grid lg:grid-cols-5">
        <div class="order-4 min-w-0 space-y-8 lg:order-none lg:col-span-3">
            @if ($plan)
                <section>
                    <h2 class="eyebrow">Plan</h2>
                    <div class="card mt-3 p-4 text-sm wrap-anywhere sm:p-5">
                        @if ($plan->reason)<p class="font-medium">{{ $plan->reason }}</p>@endif
                        <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-slate-600 marker:font-semibold marker:text-teal-700">
                            @foreach ($plan->output['steps'] ?? [] as $s)
                                <li><span class="font-medium text-slate-800">{{ $toolLabel[$s['tool']] ?? $s['tool'] }}</span>: {{ $s['why'] }}</li>
                            @endforeach
                        </ol>
                    </div>
                </section>
            @endif

            <section>
                <h2 class="eyebrow">What the agent did</h2>
                <ol class="relative mt-3 space-y-3 before:absolute before:bottom-4 before:left-4 before:top-4 before:w-px before:bg-slate-300">
                    @foreach ($case->steps->where('type', '!=', 'plan') as $step)
                        @php [$dotClass, $dotPath] = $dot[$step->type === 'question' ? 'question' : $step->status] ?? ['bg-slate-400 text-white', 'M12 12h.01']; @endphp
                        <li class="relative pl-11">
                            <span class="absolute left-0 top-2 flex h-8 w-8 items-center justify-center rounded-full ring-4 ring-slate-50 {{ $dotClass }}">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $dotPath }}"/></svg>
                            </span>
                            <div class="card p-3 text-sm wrap-anywhere sm:p-4 {{ $step->status === 'failed' ? 'border-rose-300' : ($step->status === 'retried' ? 'border-amber-300' : '') }}">
                                <div class="flex items-start justify-between gap-3">
                                    <p>
                                        <span class="font-semibold">{{ $toolLabel[$step->tool] ?? ucfirst($step->type) }}</span>
                                        @if ($step->type === 'tool' && $step->status === 'failed')<span class="ml-1 rounded-full px-2 py-0.5 text-xs font-medium {{ $step->status === 'failed' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-900' }}">{{ $step->status }}</span>@endif
                                    </p>
                                    @if ($step->duration_ms)<span class="shrink-0 font-mono text-xs text-slate-500">{{ number_format($step->duration_ms / 1000, 1) }} s</span>@endif
                                </div>
                                @if ($step->reason)<p class="mt-1 text-slate-600">{{ $step->reason }}</p>@endif
                                @if ($step->type === 'question')
                                    <p class="mt-2 rounded-lg bg-amber-50 p-2 text-amber-900">{{ $step->input['question'] ?? '' }}</p>
                                    @if ($step->output)<p class="mt-1 text-slate-600">Answer ({{ $step->output['answered_by'] ?? 'user' }}): {{ $step->output['answer'] }}</p>@endif
                                @endif
                                @if ($step->type === 'tool' && $step->output)
                                    <details class="mt-2 text-xs text-slate-500">
                                        <summary class="inline-flex min-h-11 cursor-pointer items-center font-medium hover:text-teal-700 sm:min-h-0">Details</summary>
                                        <pre class="mt-1 max-h-60 overflow-auto whitespace-pre-wrap rounded-lg bg-slate-50 p-2 ring-1 ring-slate-200">{{ json_encode(['input' => $step->input, 'output' => $step->output], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                    </details>
                                @endif
                            </div>
                        </li>
                    @endforeach
                    @if ($working)
                        <li class="relative pl-11">
                            <span class="absolute left-0 top-1 flex h-8 w-8 items-center justify-center rounded-full bg-white ring-4 ring-slate-50">
                                <span class="h-3 w-3 animate-pulse rounded-full bg-teal-500"></span>
                            </span>
                            <p class="rounded-2xl border border-dashed border-slate-300 p-3 text-sm text-slate-500">Working on the next step…</p>
                        </li>
                    @endif
                </ol>
            </section>

        </div>

        <div class="order-1 min-w-0 lg:order-none lg:col-span-2">
            <section class="lg:sticky lg:top-6">
                <h2 class="eyebrow">Document</h2>
                @foreach ($case->documents as $doc)
                    @if (str_starts_with($doc->mime, 'image/'))
                        <a href="{{ route('documents.show', [$case, $doc]) }}" target="_blank" class="card mt-3 block p-2">
                            <img src="{{ route('documents.show', [$case, $doc]) }}" alt="{{ $doc->original_name }}" class="max-h-[60vh] w-full rounded-xl object-contain lg:max-h-[80vh]">
                        </a>
                    @else
                        <a href="{{ route('documents.show', [$case, $doc]) }}" target="_blank" class="card mt-3 block p-4 text-sm font-medium text-teal-700 hover:underline">{{ $doc->original_name }}</a>
                    @endif
                @endforeach
                <p class="mt-2 text-xs text-slate-500">Click the document to open it full size.</p>
            </section>
        </div>

        @if ($case->checks->isNotEmpty())
            <section class="order-2 min-w-0 lg:order-none lg:col-span-5">
                <h2 class="eyebrow">Checks (decided by fixed rules, not by the AI)</h2>
                {{-- Below sm each check is a stacked card; from sm up it is a normal table. --}}
                <div class="card mt-3 overflow-hidden">
                    <table class="block w-full text-left text-sm md:table">
                        <thead class="hidden bg-slate-50 md:table-header-group text-xs uppercase tracking-wide text-slate-500">
                            <tr><th class="px-4 py-3">Check</th><th class="px-4 py-3">On the document</th><th class="px-4 py-3">In the registry</th><th class="px-4 py-3">Result</th></tr>
                        </thead>
                        <tbody class="block divide-y divide-slate-200 md:table-row-group md:divide-slate-100">
                            @foreach ($case->checks as $check)
                                <tr class="block space-y-2 p-4 align-top md:table-row md:space-y-0 md:p-0">
                                    <td class="block font-semibold capitalize md:table-cell md:px-4 md:py-3 md:font-medium md:normal-case">{{ $check->field === 'gpa' ? 'GPA' : str_replace('_', ' ', $check->field) }}</td>
                                    <td class="block wrap-anywhere md:table-cell md:px-4 md:py-3">
                                        <span class="block text-xs text-slate-500 md:hidden">On the document</span>
                                        {{ $check->document_value ?? '-' }}
                                        @if ($check->confidence !== null && $check->confidence < 0.9)<span class="text-xs text-amber-700">({{ round($check->confidence * 100) }}% sure)</span>@endif
                                        @if ($check->source_snippet)<p class="text-xs text-slate-500">“{{ \Illuminate\Support\Str::limit($check->source_snippet, 80) }}”</p>@endif
                                    </td>
                                    <td class="block wrap-anywhere md:table-cell md:px-4 md:py-3"><span class="block text-xs text-slate-500 md:hidden">In the registry</span>{{ $check->registry_value ?? '-' }}</td>
                                    <td class="block md:table-cell md:px-4 md:py-3 {{ $resultStyle[$check->result] }}"><span class="mr-1 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold uppercase {{ $resultBadge[$check->result] }}">{{ $check->result }}</span> {{ $check->reason }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        @if ($draft)
            <section class="order-3 min-w-0 rounded-2xl border-2 border-teal-600 bg-white p-4 shadow-sm sm:p-6 lg:order-none lg:col-span-5">
                <div class="flex items-start gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-teal-50 text-teal-700 ring-1 ring-teal-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                    </span>
                    <div>
                        <h2 class="font-semibold">Email ready, waiting for your approval</h2>
                        <p class="mt-0.5 text-sm text-slate-500">Nothing has been sent. Read it, then approve or discard.</p>
                    </div>
                </div>
                <dl class="mt-4 space-y-1 text-sm">
                    <div class="flex gap-2"><dt class="w-16 shrink-0 text-slate-500">To</dt><dd class="min-w-0 font-medium wrap-anywhere">{{ $draft->to }}</dd></div>
                    <div class="flex gap-2"><dt class="w-16 shrink-0 text-slate-500">Subject</dt><dd class="min-w-0 font-medium wrap-anywhere">{{ $draft->subject }}</dd></div>
                </dl>
                <pre class="mt-3 whitespace-pre-wrap rounded-lg bg-slate-50 p-3 font-sans text-sm ring-1 ring-slate-200 wrap-anywhere sm:p-4">{{ $draft->body }}</pre>
                @if (in_array($case->decision, ['rejected', 'reupload_requested'], true))
                    <p class="mt-3 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800 wrap-anywhere">
                        The reviewer {{ $case->decision === 'rejected' ? 'rejected this file' : 'asked for a new upload' }}: “{{ $case->decision_note }}” Check with them before you send this result.
                    </p>
                @endif
                <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                    <button wire:click="approveEmail({{ $draft->id }})" wire:confirm="Send this email to {{ $draft->to }}? This cannot be undone."
                            class="btn btn-primary min-h-12 px-5 text-base sm:min-h-11 sm:text-sm">Approve and send</button>
                    <button wire:click="discardEmail({{ $draft->id }})" wire:confirm="Discard this email? Nothing will be sent." class="btn btn-ghost min-h-12 px-5 text-base sm:min-h-11 sm:text-sm">Discard</button>
                </div>
            </section>
        @elseif ($sent)
            <p class="order-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 wrap-anywhere lg:order-none lg:col-span-5">
                Sent to {{ $sent->to }} {{ $sent->approved_at->diffForHumans() }}, after your approval. (Demo: emails go to the server log, not a real inbox.)
            </p>
        @elseif ($discarded)
            <p class="order-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700 wrap-anywhere lg:order-none lg:col-span-5">
                You discarded the email to {{ $discarded->to }}. Nothing was sent.
            </p>
        @endif
    </div>

</div>
