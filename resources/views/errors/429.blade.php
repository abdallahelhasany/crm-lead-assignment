@extends('layouts.app')
@section('title', 'Too many requests')
@section('content')
    <div class="error-page">
        <p class="error-code">429</p>
        <h1 class="error-title">Slow down for a moment</h1>
        <p class="lede">Too many requests arrived in a short window. Wait a minute and try again.</p>
        <a class="btn btn-primary" href="{{ route('dashboard') }}">Back to the dashboard</a>
    </div>
@endsection
