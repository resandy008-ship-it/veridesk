<?php

namespace App\Console\Commands;

use App\Support\SampleCases;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * Renders the fictional sample documents to public/samples/*.png with headless Chrome.
 * Every document carries a SPECIMEN watermark and uses invented institutions.
 */
class BuildSpecimens extends Command
{
    protected $signature = 'veridesk:specimens {--chrome= : Path to Chrome or Chromium}';

    protected $description = 'Render the fictional sample documents used by the demo and the evaluation';

    public function handle(): int
    {
        $chrome = $this->option('chrome') ?: $this->findChrome();
        $registry = collect(json_decode(File::get(base_path('registrar-api/data/records.json')), true)['records'])->keyBy('number');
        $tmp = storage_path('app/specimens');
        File::ensureDirectoryExists($tmp);

        foreach (SampleCases::all() as $key => $case) {
            $doc = $case['doc'];
            $record = $registry[$doc['registry_number'] ?? $doc['number'] ?? ''] ?? null;
            [$view, $width, $height] = match ($doc['type']) {
                'marksheet' => ['specimens.marksheet', 1240, 1754],
                'ijazah' => ['specimens.ijazah', 1754, 1240],
                'receipt' => ['specimens.receipt', 640, 960],
            };

            $html = view($view, ['doc' => $doc, 'record' => $record, 'subjects' => $this->subjects($doc, $record)])->render();
            File::put($htmlPath = "{$tmp}/{$key}.html", $html);

            $png = SampleCases::file($key);
            (new Process([$chrome, '--headless=new', '--disable-gpu', '--hide-scrollbars', '--force-device-scale-factor=1',
                "--window-size={$width},{$height}", '--virtual-time-budget=3000', "--screenshot={$png}",
                'file:///'.str_replace('\\', '/', $htmlPath)]))->setTimeout(60)->mustRun();

            $this->line("  {$key}.png");
        }

        $this->info('Sample documents written to public/samples.');

        return self::SUCCESS;
    }

    /** Eight subjects whose marks add up to the total printed on the document (or a deliberately wrong sum). */
    private function subjects(array $doc, ?array $record): array
    {
        if ($doc['type'] !== 'marksheet') {
            return [];
        }

        $names = match (true) {
            str_contains($record['program'] ?? '', 'Commerce') => ['Financial Accounting', 'Business Law', 'Cost Accounting', 'Corporate Finance', 'Income Tax', 'Auditing', 'Business Statistics', 'Managerial Economics'],
            str_contains($record['program'] ?? '', 'Computer') => ['Data Structures', 'Algorithms', 'Operating Systems', 'Database Systems', 'Computer Networks', 'Software Engineering', 'Discrete Mathematics', 'Machine Learning'],
            str_contains($record['program'] ?? '', 'Physics') => ['Classical Mechanics', 'Electromagnetism', 'Quantum Mechanics', 'Thermodynamics', 'Optics', 'Mathematical Physics', 'Electronics', 'Solid State Physics'],
            str_contains($record['program'] ?? '', 'Engineering') => ['Engineering Mathematics', 'Thermodynamics', 'Fluid Mechanics', 'Machine Design', 'Manufacturing Processes', 'Strength of Materials', 'Control Systems', 'Project Work'],
            default => ['Principles of Management', 'Business Communication', 'Marketing Management', 'Human Resource Management', 'Financial Management', 'Business Environment', 'Organisational Behaviour', 'Economics'],
        };

        $sum = $doc['subjects_total'] ?? $doc['total'];
        $marks = array_fill(0, 8, intdiv($sum, 8));
        $marks[0] += $sum % 8;
        foreach ([[1, 2, 17], [3, 4, 9], [5, 6, 23], [7, 0, 6]] as [$up, $down, $delta]) {
            $marks[$up] += $delta; // shifts cancel out, so the sum stays exact
            $marks[$down] -= $delta;
        }

        return array_combine($names, $marks);
    }

    private function findChrome(): string
    {
        foreach (['C:\Program Files\Google\Chrome\Application\chrome.exe', 'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe',
            '/usr/bin/google-chrome', '/usr/bin/chromium', '/usr/bin/chromium-browser'] as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        throw new \RuntimeException('Chrome not found, pass --chrome=');
    }
}
