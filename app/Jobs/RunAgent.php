<?php

namespace App\Jobs;

use App\Agent\AgentRunner;
use App\Models\Application;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunAgent implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public int $tries = 1; // a half-finished run must not start over by itself

    public function __construct(public Application $case, public ?string $answer = null, public bool $autoAnswer = false) {}

    public function handle(AgentRunner $runner): void
    {
        $runner->run($this->case, $this->answer, $this->autoAnswer);
    }
}
