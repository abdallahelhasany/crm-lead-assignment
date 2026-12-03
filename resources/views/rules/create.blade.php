@extends('layouts.app')

@section('title', 'New rule')
@section('heading', 'New assignment rule')
@section('lede', 'Give the rule a priority, a condition and the reps it may choose from.')
@section('actions')
    <a class="btn btn-quiet" href="{{ route('rules.index') }}">Back to rules</a>
@endsection

@section('content')
    <section class="card">
        <form method="post" action="{{ route('rules.store') }}">
            @include('rules._form', ['submitLabel' => 'Create rule'])
        </form>
    </section>
@endsection
