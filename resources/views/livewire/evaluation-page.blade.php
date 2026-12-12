@php
    $label = ['verified' => 'Verified', 'needs_review' => 'Needs review', 'mismatch' => 'Mismatch'];
    $pill = ['verified' => 'bg-emerald-100 text-emerald-800', 'needs_review' => 'bg-amber-100 text-amber-900', 'mismatch' => 'bg-rose-100 text-rose-800'];
@endphp
<div @if ($run?->status === 'running') wire:poll.2s @endif>
    <section class="hero rounded-3xl px-5 py-8 text-white sm:px-10">
        <p class="text-xs font-semibold uppercase tracking-wider text-teal-200">Measured, not claimed</p>
        <h1 class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">Evaluation</h1>
        <p class="mt-3 max-w-3xl text-teal-50">
            The agent runs every fictional sample case end to end, the same way an officer would, and each verdict is compared
            with the verdict a careful human would reach. Misses are shown, not hidden. Questions the agent asks are answered with
            a fixed reply so the run needs nobody at the keyboard.
        </p>
    </section>

    <div class="mt-6 grid gap-4 md:grid-cols-3">
        <div class="card flex flex-col border-t-4 border-t-emerald-500 p-5">
            <p class="eyebrow">Correct verdicts</p>
            <p class="mt-3 text-2xl font-semibold tracking-tight lg:text-3xl">{{ $run ? "{$run->correct} / {$run->total}" : '-' }}</p>
            <p class="mt-1 text-sm text-slate-500">@if ($run && $finished){{ round($run->correct / $finished * 100) }}% of the {{ $finished }} cases run so far @else agent verdict against the expected one @endif</p>
        </div>
        <div class="card flex flex-col border-t-4 border-t-teal-600 p-5">
            <p class="eyebrow">Agent time per file (median)</p>
            <p class="mt-3 text-2xl font-semibold tracking-tight lg:text-3xl">{{ $median ? number_format($median, 1).' s' : '-' }}</p>
            <p class="mt-1 text-sm text-slate-500">measured, from start to result</p>
        </div>
        <div class="card flex flex-col border-t-4 border-t-slate-400 p-5">
            <p class="eyebrow">The same check by hand</p>
            <p class="mt-3 text-2xl font-semibold tracking-tight lg:text-3xl">1-2 working days</p>
            <p class="mt-1 text-sm text-slate-500">by hand, from my own experience; not measured here</p>
        </div>
    </div>

    <div class="mt-6 flex flex-wrap items-center gap-3">
        <button wire:click="runEvaluation" wire:loading.attr="disabled" @disabled($run?->status === 'running')
                class="btn btn-primary w-full px-5 py-2.5 text-base disabled:opacity-50 sm:w-auto">
            {{ $run?->status === 'running' ? "Running… {$finished} of {$run->total} done" : 'Run evaluation' }}
        </button>
        @if ($run)
            <span class="text-sm text-slate-500">Last run started {{ $run->created_at->diffForHumans() }}</span>
        @endif
        @if ($message)<span class="text-sm text-amber-700">{{ $message }}</span>@endif
    </div>

    @if ($run)
        {{-- Below sm each row is a stacked card; from sm up it is a normal table. --}}
        <div class="card mt-6 overflow-hidden">
            <table class="block w-full text-left text-sm md:table">
                <thead class="hidden bg-slate-50 md:table-header-group text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">Case</th><th class="px-4 py-3">Expected</th><th class="px-4 py-3">Agent</th><th class="px-4 py-3">Agent time</th><th class="px-4 py-3"></th></tr>
                </thead>
                <tbody class="block divide-y divide-slate-200 md:table-row-group md:divide-slate-100">
                    @foreach ($run->results as $r)
                        <tr class="block p-4 md:table-row md:p-0">
                            <td class="block pb-2 md:table-cell md:px-4 md:py-3">
                                <a href="{{ asset("samples/{$r['key']}.png") }}" target="_blank" class="font-medium hover:underline">{{ $r['title'] }}</a>
                            </td>
                            <td class="flex justify-between gap-3 py-1 md:table-cell md:px-4 md:py-3"><span class="text-slate-500 md:hidden">Expected</span><span class="whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium {{ $pill[$r['expected']] }}">{{ $label[$r['expected']] }}</span></td>
                            <td class="flex justify-between gap-3 py-1 md:table-cell md:px-4 md:py-3">
                                <span class="text-slate-500 md:hidden">Agent</span>
                                @if ($r['status'] === 'pending')
                                    <span class="text-slate-500">waiting</span>
                                @elseif ($r['actual'])
                                    <span class="font-semibold {{ ($r['correct'] ?? false) ? 'text-emerald-700' : 'text-rose-700' }}">
                                        {{ ($r['correct'] ?? false) ? '✓' : '✗' }} {{ $label[$r['actual']] }}
                                    </span>
                                @else
                                    <span class="font-semibold text-rose-700">✗ no verdict ({{ $r['status'] }})</span>
                                @endif
                            </td>
                            <td class="flex justify-between gap-3 py-1 font-mono text-xs text-slate-600 md:table-cell md:px-4 md:py-3"><span class="font-sans text-sm text-slate-500 md:hidden">Agent time</span>{{ isset($r['agent_ms']) ? number_format($r['agent_ms'] / 1000, 1).' s' : '' }}</td>
                            <td class="block md:table-cell md:px-4 md:py-3 md:text-right">
                                @isset($r['case'])<a href="{{ route('cases.show', $r['case']) }}" class="inline-flex min-h-11 items-center font-medium text-teal-700 hover:underline">See what the agent did</a>@endisset
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
