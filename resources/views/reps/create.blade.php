@extends('layouts.app')

@section('title', 'Add a rep')
@section('heading', 'Add a rep')
@section('lede', 'Caps control how many leads the rules may give this person in a day and in a month.')
@section('actions')
    <a class="btn btn-quiet" href="{{ route('team.index') }}">Back to the team</a>
@endsection

@section('content')
    <section class="card">
        <form method="post" action="{{ route('reps.store') }}">
            @include('reps._form', ['submitLabel' => 'Add to the team'])
        </form>
    </section>
@endsection
