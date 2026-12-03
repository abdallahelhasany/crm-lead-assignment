@extends('layouts.app')
@section('title', 'Down for maintenance')
@section('content')
    <div class="error-page">
        <p class="error-code">503</p>
        <h1 class="error-title">Back in a few minutes</h1>
        <p class="lede">The desk is being updated. Leads that arrive meanwhile are still accepted by the API.</p>
        <a class="btn btn-primary" href="{{ route('dashboard') }}">Try again</a>
    </div>
@endsection
