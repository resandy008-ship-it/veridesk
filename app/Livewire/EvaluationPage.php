<?php

namespace App\Livewire;

use App\Jobs\RunEvaluation;
use App\Models\EvalRun;
use Livewire\Component;

class EvaluationPage extends Component
{
    public ?string $message = null;

    public function runEvaluation(): void
    {
        $last = EvalRun::latest('id')->first();
        if ($last?->status === 'running' && $last->updated_at->gt(now()->subMinutes(15))) {
            $this->message = 'An evaluation is already running.';

            return;
        }
        if (rescue(fn () => app(\App\Agent\Registrar::class)->outageUntil(), null, false)) {
            $this->message = 'The registry outage is switched on, so every case would fail. Bring the registry back on the home page first.';

            return;
        }
        // shortcut: one global cooldown protects the free Gemini quota; per-user limits would need accounts
        if ($last && $last->created_at->gt(now()->subMinutes(10))) {
            $this->message = 'The last evaluation started less than 10 minutes ago. Please look at its results.';

            return;
        }

        RunEvaluation::start();
        $this->message = null;
    }

    public function render()
    {
        $run = EvalRun::latest('id')->first();
        $times = collect($run?->results)->pluck('agent_ms')->filter()->sort()->values();

        return view('livewire.evaluation-page', [
            'run' => $run,
            'median' => $times->isEmpty() ? null : $times[intdiv($times->count(), 2)] / 1000,
            'finished' => collect($run?->results)->where('status', '!=', 'pending')->count(),
        ]);
    }
}
