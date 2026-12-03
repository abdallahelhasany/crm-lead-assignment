@extends('layouts.app')

@section('title', 'Assignment rules')
@section('heading', 'Assignment rules')
@section('lede', 'Rules run top to bottom. The first one that matches supplies the rep pool and the strategy; if none of its reps is eligible, the next matching rule gets a turn.')
@section('actions')
    @if (auth()->user()->isAdmin())
        <a class="btn btn-primary" href="{{ route('rules.create') }}">New rule</a>
    @endif
@endsection

@section('content')
    <section class="card">
        <div class="card-head">
            <h2 class="card-title">{{ $rules->count() }} {{ \Illuminate\Support\Str::plural('rule', $rules->count()) }}</h2>
            <span class="meta">{{ $activeCount }} active</span>
        </div>

        @if ($rules->isEmpty())
            <x-empty title="No rules yet" hint="Without a rule, every lead lands in the waiting queue." />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th class="num">Order</th>
                        <th>Rule</th>
                        <th>When</th>
                        <th>Then</th>
                        <th>State</th>
                        <th class="right">Fired</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($rules as $rule)
                        <tr class="{{ $rule->is_active ? '' : 'row-muted' }}">
                            <td class="num">{{ $loop->iteration }}</td>
                            <td>
                                <span class="link-strong">{{ $rule->name }}</span>
                                <span class="cell-sub">Priority {{ $rule->priority }}</span>
                            </td>
                            <td>{{ $rule->conditionLabel() }}</td>
                            <td>
                                {{ $rule->targetLabel() }}
                                @if ($rule->pool->isNotEmpty())
                                    <span class="cell-sub">{{ $rule->pool->pluck('name')->implode(', ') }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($rule->is_active)
                                    <x-badge tone="ok">Active</x-badge>
                                @else
                                    <x-badge tone="muted">Paused</x-badge>
                                @endif
                            </td>
                            <td class="right num">{{ $rule->events_count }}</td>
                            <td class="right nowrap">
                                @if (auth()->user()->isAdmin())
                                    <form method="post" action="{{ route('rules.move', $rule) }}" class="inline-form">
                                        @csrf
                                        <input type="hidden" name="direction" value="up">
                                        <button type="submit" class="btn btn-quiet btn-sm" @disabled($loop->first) title="Move up">↑</button>
                                    </form>
                                    <form method="post" action="{{ route('rules.move', $rule) }}" class="inline-form">
                                        @csrf
                                        <input type="hidden" name="direction" value="down">
                                        <button type="submit" class="btn btn-quiet btn-sm" @disabled($loop->last) title="Move down">↓</button>
                                    </form>
                                    <a class="link-quiet" href="{{ route('rules.edit', $rule) }}">Edit</a>
                                    <form method="post" action="{{ route('rules.destroy', $rule) }}" class="inline-form" onsubmit="return confirm('Delete this rule? Past assignments stay in the history.');">
                                        @csrf
                                        @method('delete')
                                        <button type="submit" class="btn btn-quiet btn-sm danger-text">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="card">
        <div class="card-head">
            <h2 class="card-title">How a lead is placed</h2>
        </div>
        <ol class="steps">
            <li><span class="step-num">1</span><div><strong>Match.</strong> Each active rule is checked in order. Region, source and product are compared case-insensitively, and a rule can hold several values ("cairo, giza").</div></li>
            <li><span class="step-num">2</span><div><strong>Eligibility.</strong> A rep on leave, inactive, at the daily cap or at the monthly cap is skipped, never assigned.</div></li>
            <li><span class="step-num">3</span><div><strong>Pick.</strong> Round robin takes the rep who has gone longest without a lead. Least loaded takes the fewest assignments this month, then today.</div></li>
            <li><span class="step-num">4</span><div><strong>Fall through.</strong> If every rep in the matched rule is skipped, the next matching rule is tried. When nothing fits, the lead waits in the queue with the reason written down.</div></li>
        </ol>
    </section>
@endsection
