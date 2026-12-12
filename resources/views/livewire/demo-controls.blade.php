<div class="card {{ $until ? 'border-rose-300 bg-rose-50' : '' }} p-4 sm:p-5" @if ($until) wire:poll.10s @endif>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex min-w-0 flex-1 basis-64 items-start gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $until ? 'bg-rose-200 text-rose-800' : 'bg-rose-50 text-rose-700 ring-1 ring-rose-200' }}">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 3L5 14h6l-1 7 8-11h-6l1-7z"/></svg>
            </span>
            <div>
                <p class="font-semibold">Make a step fail: simulate a registry outage</p>
                <p class="mt-0.5 text-sm text-slate-600">
                    @if (! $reachable)
                        The registrar service cannot be reached right now.
                    @elseif ($until)
                        <span class="font-semibold text-rose-700">The registrar is down</span> for every new run for about {{ max(1, (int) ceil(($until - time()) / 60)) }} more {{ max(1, (int) ceil(($until - time()) / 60)) === 1 ? 'minute' : 'minutes' }}, then it comes back by itself.
                        Start a case to see the agent retry, ask you, and stop without sending anything.
                    @else
                        Turns the university registrar off for 5 minutes, then it comes back by itself.
                    @endif
                </p>
            </div>
        </div>
        @if ($reachable)
            <button wire:click="toggle" class="btn w-full sm:w-auto {{ $until ? 'btn-dark' : 'border border-rose-300 bg-white text-rose-700 hover:bg-rose-50' }}">
                {{ $until ? 'Bring the registry back' : 'Simulate outage' }}
            </button>
        @endif
    </div>
</div>
