@extends('layouts.app')

@section('title', 'Team')
@section('heading', 'Team load')
@section('lede', 'Assignments against caps, open leads and who is away. A rep at their cap or on leave is skipped by the rules.')
@section('actions')
    @if (auth()->user()->isAdmin())
        <a class="btn btn-primary" href="{{ route('reps.create') }}">Add a rep</a>
    @endif
@endsection

@section('content')
    <section class="card">
        <div class="card-head">
            <h2 class="card-title">{{ $users->count() }} people</h2>
            <span class="meta">Caps reset daily and monthly</span>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Person</th>
                    <th>Role</th>
                    <th>Availability</th>
                    <th class="load-cell">Today</th>
                    <th class="load-cell">This month</th>
                    <th class="right">Open leads</th>
                    <th class="right">Breached</th>
                    <th class="right">Last assigned</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>
                            <span class="owner"><x-avatar :user="$user" />{{ $user->name }}</span>
                            <span class="cell-sub">{{ $user->email }}</span>
                        </td>
                        <td>{{ $user->role->label() }}</td>
                        <td>
                            @if (auth()->user()->isAdmin() || auth()->id() === $user->id)
                                <form method="post" action="{{ route('team.availability', $user) }}" class="inline-form">
                                    @csrf
                                    @method('patch')
                                    <select name="availability" class="select-compact" onchange="this.form.submit()">
                                        @foreach (\App\Enums\RepAvailability::cases() as $availability)
                                            <option value="{{ $availability->value }}" @selected($user->availability === $availability)>{{ $availability->label() }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            @else
                                <x-badge :tone="$user->availability->tone()">{{ $user->availability->label() }}</x-badge>
                            @endif
                        </td>
                        <td class="load-cell">
                            @include('partials.load', ['used' => $user->daily_assignments_count, 'cap' => $user->daily_cap])
                        </td>
                        <td class="load-cell">
                            @include('partials.load', ['used' => $user->monthly_assignments_count, 'cap' => $user->monthly_cap])
                        </td>
                        <td class="right num">{{ $user->open_leads_count }}</td>
                        <td class="right num">{{ $user->breached_leads_count }}</td>
                        <td class="right num">{{ $user->last_assigned_at?->diffForHumans(short: true) ?? '—' }}</td>
                        <td class="right">
                            @if (auth()->user()->isAdmin())
                                <a class="link-quiet" href="{{ route('reps.edit', $user) }}">Edit</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
