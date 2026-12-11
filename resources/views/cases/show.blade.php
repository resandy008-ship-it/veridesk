@extends('layouts.app')

@section('title', 'Verification case')

@section('content')
    <livewire:case-page :case="$case" />
@endsection
