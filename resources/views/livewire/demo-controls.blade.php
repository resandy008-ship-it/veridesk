<div class="rounded-xl border {{ $until ? 'border-red-300 bg-red-50' : 'border-slate-200 bg-white' }} p-4" @if ($until) wire:poll.10s @endif>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="font-medium">Make a step fail: simulate a registry outage</p>
            <p class="text-sm text-slate-600">
                @if (! $reachable)
                    The registrar service cannot be reached right now.
                @elseif ($until)
                    <span class="font-semibold text-red-700">The registrar is down</span> for every new run until {{ \Illuminate\Support\Carbon::createFromTimestamp($until)->format('H:i:s') }} UTC.
                    Start a case to see the agent retry, ask you, and stop without sending anything.
                @else
                    Turns the university registrar off for 5 minutes, then it comes back by itself.
                @endif
            </p>
        </div>
        @if ($reachable)
            <button wire:click="toggle" class="rounded-lg px-4 py-2 text-sm font-medium {{ $until ? 'bg-slate-900 text-white hover:bg-slate-700' : 'border border-red-300 text-red-700 hover:bg-red-100' }}">
                {{ $until ? 'Bring the registry back' : 'Simulate outage' }}
            </button>
        @endif
    </div>
</div>
