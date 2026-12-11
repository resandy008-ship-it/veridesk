@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="card mx-auto max-w-xl p-8 text-center sm:p-10">
        <p class="eyebrow">Error {{ $code }}</p>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight">{{ $title }}</h1>
        <p class="mt-3 text-slate-600">{{ $text }}</p>
        <a href="{{ route('home') }}" class="btn btn-primary mt-6 w-full px-5 sm:w-auto">Start a new verification</a>
    </div>
@endsection
