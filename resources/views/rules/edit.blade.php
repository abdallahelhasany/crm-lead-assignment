@extends('layouts.app')

@section('title', 'Edit '.$rule->name)
@section('heading', 'Edit rule')
@section('lede', $rule->name)
@section('actions')
    <a class="btn btn-quiet" href="{{ route('rules.index') }}">Back to rules</a>
@endsection

@section('content')
    <section class="card">
        <form method="post" action="{{ route('rules.update', $rule) }}">
            @method('put')
            @include('rules._form', ['submitLabel' => 'Save rule'])
        </form>
    </section>
@endsection
