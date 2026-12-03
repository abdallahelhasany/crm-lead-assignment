@extends('layouts.app')
@section('title', 'Something broke')
@section('content')
    <div class="error-page">
        <p class="error-code">500</p>
        <h1 class="error-title">Something broke on our side</h1>
        <p class="lede">The error is in the log with a timestamp. Nothing was lost, try the page again.</p>
        <a class="btn btn-primary" href="{{ route('dashboard') }}">Back to the dashboard</a>
    </div>
@endsection
