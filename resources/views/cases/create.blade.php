@extends('layouts.app')

@section('title', 'New verification request')

@section('content')
    <h1 class="text-3xl font-semibold tracking-tight">Verify an academic document</h1>
    <p class="mt-2 max-w-2xl text-slate-600">
        Tell the agent what you need in plain words and attach the marksheet or diploma (a phone photo is fine).
        It reads the document, checks it with the university registrar, and prepares the result.
        Nothing is sent until a person approves it.
    </p>

    <form method="POST" action="{{ route('cases.store') }}" enctype="multipart/form-data"
          class="mt-8 space-y-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div>
            <label for="request_text" class="block text-sm font-medium">What do you need?</label>
            <textarea id="request_text" name="request_text" rows="3" required maxlength="1000"
                      class="mt-2 w-full rounded-lg border border-slate-300 p-3 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/30"
                      placeholder="Verify Priya Sharma's marksheet and send the result to hr@acme.example">{{ old('request_text') }}</textarea>
            <div class="mt-2 flex flex-wrap gap-2 text-xs">
                @foreach ([
                    "Verify Priya Sharma's marksheet and send the result to hr@acme.example",
                    'Check if this ijazah is genuine and email the admissions office at admissions@campus.example',
                    'Only confirm the CGPA on this marksheet, no email needed',
                ] as $example)
                    <button type="button" onclick="document.getElementById('request_text').value = this.dataset.text"
                            data-text="{{ $example }}"
                            class="rounded-full border border-slate-300 px-3 py-1 text-slate-600 hover:border-teal-500 hover:text-teal-700">
                        {{ $example }}
                    </button>
                @endforeach
            </div>
        </div>

        <div>
            <label for="documents" class="block text-sm font-medium">Documents</label>
            <input id="documents" name="documents[]" type="file" multiple required accept=".jpg,.jpeg,.png,.webp,.pdf"
                   class="mt-2 block w-full text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-teal-50 file:px-4 file:py-2 file:text-teal-700 hover:file:bg-teal-100">
            <p class="mt-1 text-xs text-slate-500">JPG, PNG, WebP or PDF, up to 3 files, 8 MB each.</p>
        </div>

        <button type="submit" class="rounded-lg bg-teal-600 px-5 py-2.5 font-medium text-white hover:bg-teal-700">
            Start verification
        </button>
    </form>

    <section class="mt-6">
        <livewire:demo-controls />
    </section>

    <section class="mt-10">
        <h2 class="text-lg font-semibold">No documents at hand? Try a sample case</h2>
        <p class="mt-1 text-sm text-slate-600">Fictional documents marked SPECIMEN, checked against a demo registry. You can also
            download one and upload it above with your own request.</p>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($samples as $key => $sample)
                <form method="POST" action="{{ route('samples.run', $key) }}" class="flex flex-col rounded-xl border border-slate-200 bg-white p-4">
                    @csrf
                    <p class="font-medium">{{ $sample['title'] }}</p>
                    <p class="mt-1 flex-1 text-sm text-slate-600">“{{ $sample['request'] }}”</p>
                    <div class="mt-3 flex items-center gap-3 text-sm">
                        <button class="rounded-lg bg-slate-900 px-3 py-1.5 text-white hover:bg-slate-700">Run this case</button>
                        <a href="{{ asset("samples/{$key}.png") }}" target="_blank" class="text-teal-700 hover:underline">View document</a>
                    </div>
                </form>
            @endforeach
        </div>
    </section>
@endsection
