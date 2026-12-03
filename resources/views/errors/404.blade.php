@extends('layouts.app')
@section('title', 'Not found')
@section('content')
    <div class="error-page">
        <p class="error-code">404</p>
        <h1 class="error-title">That page is not here</h1>
        <p class="lede">The lead, rule or page you asked for does not exist, or it was removed.</p>
        <a class="btn btn-primary" href="{{ route('dashboard') }}">Back to the dashboard</a>
    </div>
@endsection
