@extends('layouts.app')

@section('title', 'Verification case')

@section('content')
    <p class="text-sm text-slate-500">Case {{ $case->uuid }}</p>
    <h1 class="mt-1 text-2xl font-semibold tracking-tight">“{{ $case->request_text }}”</h1>

    <div class="mt-4 flex items-center gap-3 text-sm">
        <span class="rounded-full bg-slate-100 px-3 py-1 font-medium text-slate-700">Status: {{ str_replace('_', ' ', $case->status) }}</span>
        <span class="text-slate-500">Received {{ $case->created_at->diffForHumans() }}</span>
    </div>

    <section class="mt-8">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Documents</h2>
        <ul class="mt-3 divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
            @foreach ($case->documents as $doc)
                <li class="flex justify-between px-4 py-3 text-sm">
                    <span>{{ $doc->original_name }}</span>
                    <span class="text-slate-500">{{ $doc->mime }} · {{ number_format($doc->size / 1024) }} KB</span>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="mt-8">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Agent plan and progress</h2>
        @forelse ($case->steps as $step)
            <div class="mt-3 rounded-xl border border-slate-200 bg-white p-4 text-sm">
                <p class="font-medium">{{ $step->position }}. {{ $step->tool ?? $step->type }}</p>
                @if ($step->reason)<p class="text-slate-600">{{ $step->reason }}</p>@endif
            </div>
        @empty
            <p class="mt-3 rounded-xl border border-dashed border-slate-300 p-6 text-sm text-slate-500">
                The agent has not started on this case yet.
            </p>
        @endforelse
    </section>
@endsection
