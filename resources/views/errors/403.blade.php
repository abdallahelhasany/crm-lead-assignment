@extends('layouts.app')
@section('title', 'Not allowed')
@section('content')
    <div class="error-page">
        <p class="error-code">403</p>
        <h1 class="error-title">This part of the desk is not yours</h1>
        <p class="lede">Your role does not cover this action. Ask a manager if you need it.</p>
        <a class="btn btn-primary" href="{{ route('dashboard') }}">Back to the dashboard</a>
    </div>
@endsection
