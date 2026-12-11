@php
    $label = ['verified' => 'Verified', 'needs_review' => 'Needs review', 'mismatch' => 'Mismatch'];
@endphp
<div @if ($run?->status === 'running') wire:poll.2s @endif>
    <h1 class="text-3xl font-semibold tracking-tight">Evaluation</h1>
    <p class="mt-2 max-w-2xl text-slate-600">
        The agent runs every fictional sample case end to end, the same way an officer would, and each verdict is compared
        with the verdict a careful human would reach. Misses are shown, not hidden. Questions the agent asks are answered with
        a fixed reply so the run needs nobody at the keyboard.
    </p>

    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Correct verdicts</p>
            <p class="mt-1 text-3xl font-semibold">{{ $run ? "{$run->correct} / {$run->total}" : '-' }}</p>
            @if ($run && $finished)<p class="text-sm text-slate-500">{{ round($run->correct / $finished * 100) }}% of the {{ $finished }} cases run so far</p>@endif
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Agent time per file (median)</p>
            <p class="mt-1 text-3xl font-semibold">{{ $median ? number_format($median, 1).' s' : '-' }}</p>
            <p class="text-sm text-slate-500">measured, from start to result</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">The same check by hand</p>
            <p class="mt-1 text-3xl font-semibold">1-2 working days</p>
            <p class="text-sm text-slate-500">in our experience, often waiting on paper copies</p>
        </div>
    </div>

    <div class="mt-6 flex flex-wrap items-center gap-3">
        <button wire:click="runEvaluation" wire:loading.attr="disabled" @disabled($run?->status === 'running')
                class="rounded-lg bg-teal-600 px-5 py-2 font-medium text-white hover:bg-teal-700 disabled:opacity-50">
            {{ $run?->status === 'running' ? "Running… {$finished} of {$run->total} done" : 'Run evaluation' }}
        </button>
        @if ($run)
            <span class="text-sm text-slate-500">Last run started {{ $run->created_at->diffForHumans() }}</span>
        @endif
        @if ($message)<span class="text-sm text-amber-700">{{ $message }}</span>@endif
    </div>

    @if ($run)
        <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr><th class="px-3 py-2">Case</th><th class="px-3 py-2">Expected</th><th class="px-3 py-2">Agent</th><th class="px-3 py-2">Agent time</th><th class="px-3 py-2"></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($run->results as $r)
                        <tr>
                            <td class="px-3 py-2">
                                <a href="{{ asset("samples/{$r['key']}.png") }}" target="_blank" class="font-medium hover:underline">{{ $r['title'] }}</a>
                            </td>
                            <td class="px-3 py-2">{{ $label[$r['expected']] }}</td>
                            <td class="px-3 py-2">
                                @if ($r['status'] === 'pending')
                                    <span class="text-slate-400">waiting</span>
                                @elseif ($r['actual'])
                                    <span class="font-semibold {{ ($r['correct'] ?? false) ? 'text-emerald-700' : 'text-red-700' }}">
                                        {{ ($r['correct'] ?? false) ? '✓' : '✗' }} {{ $label[$r['actual']] }}
                                    </span>
                                @else
                                    <span class="font-semibold text-red-700">✗ no verdict ({{ $r['status'] }})</span>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-slate-600">{{ isset($r['agent_ms']) ? number_format($r['agent_ms'] / 1000, 1).' s' : '' }}</td>
                            <td class="px-3 py-2">
                                @isset($r['case'])<a href="{{ route('cases.show', $r['case']) }}" class="text-teal-700 hover:underline">See what the agent did</a>@endisset
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
