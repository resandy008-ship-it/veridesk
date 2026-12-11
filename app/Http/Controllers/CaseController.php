<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CaseController extends Controller
{
    public function create(): View
    {
        return view('cases.create');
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

        return redirect()->route('cases.show', $case);
    }

    public function show(Application $case): View
    {
        return view('cases.show', ['case' => $case->load('documents', 'steps')]);
    }
}
