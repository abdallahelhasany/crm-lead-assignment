@extends('layouts.app')
@section('title', 'Session expired')
@section('content')
    <div class="error-page">
        <p class="error-code">419</p>
        <h1 class="error-title">Your session timed out</h1>
        <p class="lede">Reload the page and try again. Nothing was saved.</p>
        <a class="btn btn-primary" href="{{ route('dashboard') }}">Back to the dashboard</a>
    </div>
@endsection
