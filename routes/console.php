<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Run on boot of the public demo, whose database starts empty, so the Evaluation page shows a measured result.
Artisan::command('veridesk:evaluate-if-empty', function () {
    if (App\Models\EvalRun::exists()) {
        return;
    }
    App\Jobs\RunEvaluation::start();
    $this->info('Evaluation queued.');
})->purpose('Queue one evaluation run if none exists yet');
