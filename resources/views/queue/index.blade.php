@extends('layouts.app')

@section('title', 'Waiting queue')
@section('heading', 'Waiting for a rep')
@section('lede', 'Leads the rules could not place. Nothing is dropped: each one carries the reason it is stuck and is picked up as soon as a rep is eligible.')
@section('actions')
    <span class="badge badge-{{ $eligibleCount > 0 ? 'ok' : 'warn' }}">{{ $eligibleCount }} {{ \Illuminate\Support\Str::plural('rep', $eligibleCount) }} eligible now</span>
@endsection

@section('content')
    <div class="grid grid-main">
        <section class="card">
            <div class="card-head">
                <h2 class="card-title">{{ $waiting->total() }} waiting</h2>
                <span class="meta">Oldest first</span>
            </div>

            @if ($waiting->isEmpty())
                <x-empty title="The queue is empty" hint="Every lead found an owner. New ones that cannot be placed land here." />
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                        <tr>
                            <th>Lead</th>
                            <th>Where from</th>
                            <th>Waiting since</th>
                            <th>Why it is stuck</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($waiting as $lead)
                            <tr>
                                <td>
                                    <a class="link-strong" href="{{ route('leads.show', $lead) }}">{{ $lead->name }}</a>
                                    <span class="cell-sub">{{ $lead->company ?? $lead->email ?? 'No company' }}</span>
                                </td>
                                <td>
                                    {{ $lead->region ?? 'No region' }}
                                    <span class="cell-sub">{{ $lead->source ?? 'No source' }}</span>
                                </td>
                                <td class="num">{{ $lead->receivedLabel() }}</td>
                                <td class="reason-cell">{{ \Illuminate\Support\Str::limit($lead->unassigned_reason, 120) }}</td>
                                <td class="right">
                                    @can('reassign', $lead)
                                        <form method="post" action="{{ route('leads.retry', $lead) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-secondary btn-sm">Try again</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                {{ $waiting->links() }}
            @endif
        </section>

        <section class="card">
            <div class="card-head">
                <h2 class="card-title">Who can take a lead now</h2>
            </div>
            <ul class="plain-list">
                @foreach ($reps as $row)
                    <li>
                        <span class="owner"><x-avatar :user="$row['rep']" />{{ $row['rep']->name }}</span>
                        @if ($row['blocked'])
                            <x-badge tone="warn">{{ $row['blocked'] }}</x-badge>
                        @else
                            <x-badge tone="ok">Free · {{ $row['rep']->daily_assignments_count }}/{{ $row['rep']->daily_cap ?? '∞' }} today</x-badge>
                        @endif
                    </li>
                @endforeach
            </ul>
            <p class="hint">A rep is eligible when they are available and under both the daily and monthly cap.</p>
        </section>
    </div>
@endsection
