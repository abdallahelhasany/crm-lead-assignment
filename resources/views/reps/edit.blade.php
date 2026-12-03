@extends('layouts.app')

@section('title', 'Edit '.$rep->name)
@section('heading', 'Edit '.$rep->name)
@section('lede', $rep->email)
@section('actions')
    <a class="btn btn-quiet" href="{{ route('team.index') }}">Back to the team</a>
@endsection

@section('content')
    <section class="card">
        <form method="post" action="{{ route('reps.update', $rep) }}">
            @method('put')
            @include('reps._form', ['submitLabel' => 'Save changes'])
        </form>
    </section>
@endsection
