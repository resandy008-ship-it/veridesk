<?php

namespace Tests\Feature;

use App\Jobs\RunEvaluation;
use App\Livewire\DemoControls;
use App\Livewire\EvaluationPage;
use App\Models\EvalRun;
use App\Support\SampleCases;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class EvaluationTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_evaluation_queues_every_sample_case_and_has_a_cooldown(): void
    {
        Queue::fake();
        Http::fake(['*/outage' => Http::sequence()->push(['outage' => true, 'until' => time() + 300])->whenEmpty(Http::response(['outage' => false, 'until' => null]))]);

        Livewire::test(EvaluationPage::class)->call('runEvaluation')->assertSet('message', fn ($m) => str_contains($m, 'outage'));
        $this->assertSame(0, EvalRun::count(), 'no run while the registry is switched off');

        Livewire::test(EvaluationPage::class)->call('runEvaluation')->assertSet('message', null);
        $run = EvalRun::sole();
        $this->assertSame(count(SampleCases::all()), $run->total);
        Queue::assertPushed(RunEvaluation::class, 1);

        Livewire::test(EvaluationPage::class)->call('runEvaluation')->assertSet('message', 'An evaluation is already running.');
        $this->assertSame(1, EvalRun::count());

        $this->get('/evaluation')->assertOk()->assertSee('Correct verdicts')->assertSee('1-2 working days');
    }

    public function test_the_outage_switch_talks_to_the_registrar(): void
    {
        Http::fake([
            // first render, the check before switching, the switch itself, the render after it
            '*/outage' => Http::sequence()->push(['until' => null])->push(['until' => null])
                ->push(['until' => now()->addMinutes(5)->timestamp])->push(['until' => now()->addMinutes(5)->timestamp]),
        ]);

        Livewire::test(DemoControls::class)->assertSee('Simulate outage')->call('toggle')->assertSee('Bring the registry back');

        Http::assertSent(fn ($request) => $request->method() === 'POST' && $request['on'] === true);
    }
}
