<?php

namespace App\Http\Controllers;

use App\Jobs\RunAgent;
use App\Models\Application;
use App\Models\Document;
use App\Support\SampleCases;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class CaseController extends Controller
{
    public function create(): View
    {
        return view('cases.create', ['samples' => SampleCases::all()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'request_text' => ['required', 'string', 'min:10', 'max:1000'],
            'documents' => ['required', 'array', 'min:1', 'max:3'],
            'documents.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:8192'],
        ]);

        $case = Application::create(['request_text' => trim($data['request_text'])]);

        foreach ($request->file('documents') as $file) {
            $case->documents()->create([
                'path' => $file->store("cases/{$case->uuid}"), // private disk, never public
                'original_name' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]);
        }

        AuditLog::record('case_created', $case, ['documents' => $case->documents()->count()], 'requester');
        RunAgent::dispatch($case);

        return redirect()->route('cases.show', $case);
    }

    /** Starts a case from one of the fictional sample documents, so anyone can try the agent without files of their own. */
    public function sample(string $key): RedirectResponse
    {
        $sample = SampleCases::find($key) ?? abort(404);
        $case = Application::create(['request_text' => $sample['request']]);
        $path = "cases/{$case->uuid}/{$key}.png";
        Storage::put($path, file_get_contents(SampleCases::file($key)));
        $case->documents()->create(['path' => $path, 'original_name' => "{$key}.png", 'mime' => 'image/png', 'size' => Storage::size($path)]);

        AuditLog::record('case_created', $case, ['sample' => $key], 'requester');
        RunAgent::dispatch($case);

        return redirect()->route('cases.show', $case);
    }

    public function document(Application $case, Document $document): StreamedResponse
    {
        abort_unless($document->application_id === $case->id, 404);

        return Storage::response($document->path, $document->original_name);
    }

    public function show(Application $case): View
    {
        return view('cases.show', ['case' => $case->load('documents', 'steps')]);
    }
}
