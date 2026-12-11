<?php

namespace App\Jobs;

use App\Agent\AgentRunner;
use App\Models\EvalRun;
use App\Support\SampleCases;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Runs one sample case of an evaluation, scores it, then queues the next one,
 * so real requests can slip in between and are not stuck behind the whole evaluation.
 * Questions are answered with a fixed reply, so the run needs nobody at the keyboard.
 */
class RunEvaluation implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public int $tries = 1;

    public function __construct(public EvalRun $run, public int $index = 0) {}

    public static function start(): EvalRun
    {
        $results = collect(SampleCases::all())->map(fn ($s, $key) => [
            'key' => $key, 'title' => $s['title'], 'expected' => $s['expected'], 'actual' => null, 'status' => 'pending',
        ])->values()->all();
        $run = EvalRun::create(['total' => count($results), 'results' => $results]);
        static::dispatch($run);

        return $run;
    }

    public function handle(AgentRunner $runner): void
    {
        $results = $this->run->results;
        $item = $results[$this->index];

        try {
            $case = SampleCases::createCase($item['key'], 'eval');
            $runner->run($case, null, autoAnswer: true);
            $case->refresh();
            $item = array_merge($item, [
                'actual' => $case->verdict,
                'status' => $case->status,
                'correct' => $case->verdict === $item['expected'],
                'case' => $case->uuid,
                'agent_ms' => $case->duration_ms,
                'steps' => $case->steps()->count(),
                'model' => $case->model ?? 'standard procedure',
            ]);
        } catch (Throwable $e) {
            report($e);
            $item = array_merge($item, ['status' => 'failed', 'correct' => false, 'error' => $e->getMessage()]);
        }

        $results[$this->index] = $item;
        $done = $this->index + 1 >= count($results);
        $this->run->update([
            'results' => $results,
            'correct' => collect($results)->where('correct', true)->count(),
            'status' => $done ? 'done' : 'running',
            'finished_at' => $done ? now() : null,
        ]);

        if (! $done) {
            static::dispatch($this->run, $this->index + 1);
        }
    }
}
