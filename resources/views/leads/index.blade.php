@extends('layouts.app')

@section('title', 'Leads')
@section('heading', 'Leads')
@section('lede', 'Every lead with its owner, its region and where it stands on first contact.')
@section('actions')
    <a class="btn btn-primary" href="{{ route('dashboard') }}#new-lead">Add a lead</a>
@endsection

@section('content')
    <form class="card filters" method="get" action="{{ route('leads.index') }}">
        <div class="field">
            <label for="q">Search</label>
            <input id="q" name="q" value="{{ $filters['q'] }}" placeholder="Name, email, phone or company">
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Any status</option>
                @foreach (\App\Enums\LeadStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="rep">Owner</label>
            <select id="rep" name="rep">
                <option value="">Anyone</option>
                <option value="none" @selected($filters['rep'] === 'none')>Nobody yet</option>
                @foreach ($reps as $rep)
                    <option value="{{ $rep->id }}" @selected($filters['rep'] === (string) $rep->id)>{{ $rep->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="region">Region</label>
            <select id="region" name="region">
                <option value="">Any region</option>
                @foreach ($regions as $region)
                    <option value="{{ $region }}" @selected($filters['region'] === $region)>{{ $region }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="source">Source</label>
            <select id="source" name="source">
                <option value="">Any source</option>
                @foreach ($sources as $source)
                    <option value="{{ $source }}" @selected($filters['source'] === $source)>{{ $source }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-secondary">Apply</button>
            <a class="btn btn-quiet" href="{{ route('leads.index') }}">Reset</a>
        </div>
    </form>

    <section class="card">
        <div class="card-head">
            <h2 class="card-title">{{ $leads->total() }} {{ \Illuminate\Support\Str::plural('lead', $leads->total()) }}</h2>
            <span class="meta">Newest first</span>
        </div>

        @if ($leads->isEmpty())
            <x-empty title="No lead matches these filters" hint="Clear a filter, or add a lead from the dashboard." />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th>Lead</th>
                        <th>Region</th>
                        <th>Source</th>
                        <th>Owner</th>
                        <th>Status</th>
                        <th>First contact</th>
                        <th class="right">Received</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($leads as $lead)
                        <tr>
                            <td>
                                <a class="link-strong" href="{{ route('leads.show', $lead) }}">{{ $lead->name }}</a>
                                <span class="cell-sub">{{ $lead->company ?? $lead->email ?? 'No company' }}</span>
                            </td>
                            <td>{{ $lead->region ?? '—' }}</td>
                            <td>{{ $lead->source ?? '—' }}</td>
                            <td>
                                @if ($lead->assignee)
                                    <span class="owner"><x-avatar :user="$lead->assignee" />{{ $lead->assignee->name }}</span>
                                @else
                                    <span class="muted">Nobody yet</span>
                                @endif
                            </td>
                            <td><x-badge :tone="$lead->status->tone()">{{ $lead->status->label() }}</x-badge></td>
                            <td><x-badge :tone="$lead->slaTone()">{{ $lead->slaLabel() }}</x-badge></td>
                            <td class="right num">{{ $lead->receivedLabel() }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            {{ $leads->links() }}
        @endif
    </section>
@endsection
