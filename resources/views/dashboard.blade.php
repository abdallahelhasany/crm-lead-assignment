@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Today at the desk')
@section('lede', 'Every lead that came in, who owns it, and which ones are running out of time for first contact.')
@section('actions')
    <a class="btn btn-secondary" href="{{ route('leads.index') }}">All leads</a>
@endsection

@section('content')
    <div class="grid grid-3 stats">
        <div class="card stat">
            <p class="stat-label">Leads received today</p>
            <p class="stat-value">{{ $stats['received_today'] }}</p>
            <p class="stat-hint">Through the form, the CSV import and the API</p>
        </div>
        <div class="card stat">
            <p class="stat-label">Routed today</p>
            <p class="stat-value">{{ $stats['routed_today'] }}</p>
            <p class="stat-hint">Assignments written by the rules</p>
        </div>
        <div class="card stat">
            <p class="stat-label">Waiting for a rep</p>
            <p class="stat-value">{{ $stats['waiting'] }}</p>
            <p class="stat-hint">No eligible rep when the rules ran</p>
        </div>
        <div class="card stat">
            <p class="stat-label">SLA at risk</p>
            <p class="stat-value">{{ $stats['at_risk'] }}</p>
            <p class="stat-hint">First contact due in under 15 minutes</p>
        </div>
        <div class="card stat">
            <p class="stat-label">Breached and still open</p>
            <p class="stat-value {{ $stats['breached_open'] > 0 ? 'is-danger' : '' }}">{{ $stats['breached_open'] }}</p>
            <p class="stat-hint">Escalated, nobody has called yet</p>
        </div>
        <div class="card stat">
            <p class="stat-label">Reps available now</p>
            <p class="stat-value">{{ $stats['available_reps'] }}</p>
            <p class="stat-hint">Available, on leave and inactive are counted apart</p>
        </div>
    </div>

    <div class="grid grid-main">
        <section class="card">
            <div class="card-head">
                <h2 class="card-title">Latest leads</h2>
                <a class="link-quiet" href="{{ route('leads.index') }}">Open the full list</a>
            </div>

            @if ($recent->isEmpty())
                <x-empty title="No leads yet" hint="Add one with the form on this page, or POST to /api/v1/leads." />
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                        <tr>
                            <th>Lead</th>
                            <th>Region</th>
                            <th>Owner</th>
                            <th>Status</th>
                            <th>First contact</th>
                            <th class="right">Received</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($recent as $lead)
                            <tr>
                                <td>
                                    <a class="link-strong" href="{{ route('leads.show', $lead) }}">{{ $lead->name }}</a>
                                    <span class="cell-sub">{{ $lead->company ?? $lead->email ?? 'No company' }}</span>
                                </td>
                                <td>{{ $lead->region ?? '—' }}</td>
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
            @endif
        </section>

        <section class="card">
            <div class="card-head">
                <h2 class="card-title">Add a lead</h2>
                <span class="meta">Rules run on save</span>
            </div>

            <form method="post" action="{{ route('leads.store') }}">
                @csrf
                <div class="field">
                    <label for="name">Name</label>
                    <input id="name" name="name" value="{{ old('name') }}" required maxlength="120">
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="company">Company</label>
                        <input id="company" name="company" value="{{ old('company') }}" maxlength="120">
                    </div>
                    <div class="field">
                        <label for="region">Region</label>
                        <input id="region" name="region" value="{{ old('region') }}" list="region-list" maxlength="80">
                        <datalist id="region-list">
                            <option value="cairo"></option>
                            <option value="giza"></option>
                            <option value="alexandria"></option>
                            <option value="mansoura"></option>
                            <option value="delta"></option>
                        </datalist>
                    </div>
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="190">
                    </div>
                    <div class="field">
                        <label for="phone">Phone</label>
                        <input id="phone" name="phone" value="{{ old('phone') }}" maxlength="32">
                    </div>
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="source">Source</label>
                        <select id="source" name="source">
                            <option value="website">website</option>
                            <option value="referral">referral</option>
                            <option value="partner">partner</option>
                            <option value="linkedin">linkedin</option>
                            <option value="cold-call">cold-call</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="product">Product</label>
                        <select id="product" name="product">
                            <option value="erp">erp</option>
                            <option value="crm">crm</option>
                            <option value="web-platform">web-platform</option>
                            <option value="mobile-app">mobile-app</option>
                        </select>
                    </div>
                </div>
                <div class="field">
                    <label for="message">What do they want</label>
                    <textarea id="message" name="message" rows="3" maxlength="2000">{{ old('message') }}</textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Create and route</button>
            </form>
        </section>
    </div>

    <div class="grid grid-main">
        <section class="card">
            <div class="card-head">
                <h2 class="card-title">Leads received, last 7 days</h2>
                <span class="meta">New leads per day</span>
            </div>
            <div class="chart" role="img" aria-label="Leads received per day over the last seven days">
                @foreach ($trend as $day)
                    <div class="chart-col">
                        <div class="chart-plot">
                            <div class="chart-bar" style="height: {{ $day['height'] }}%"></div>
                        </div>
                        <span class="chart-label">{{ $day['label'] }}</span>
                        <span class="chart-value num">{{ $day['count'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="card">
            <div class="card-head">
                <h2 class="card-title">Waiting for a rep</h2>
                <a class="link-quiet" href="{{ route('queue.index') }}">Queue</a>
            </div>

            @if ($waiting->isEmpty())
                <x-empty title="Nothing waiting" hint="Every lead found an eligible rep." />
            @else
                <ul class="plain-list">
                    @foreach ($waiting as $lead)
                        <li>
                            <a class="link-strong" href="{{ route('leads.show', $lead) }}">{{ $lead->name }}</a>
                            <span class="cell-sub">{{ \Illuminate\Support\Str::limit($lead->unassigned_reason, 90) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <section class="card">
        <div class="card-head">
            <h2 class="card-title">Rep load against caps</h2>
            <span class="meta">SLA window: {{ $slaMinutes }} minutes</span>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Rep</th>
                    <th>Availability</th>
                    <th class="load-cell">Today</th>
                    <th class="load-cell">This month</th>
                    <th class="right">Open leads</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($reps as $rep)
                    <tr>
                        <td><span class="owner"><x-avatar :user="$rep" />{{ $rep->name }}</span></td>
                        <td><x-badge :tone="$rep->availability->tone()">{{ $rep->availability->label() }}</x-badge></td>
                        <td class="load-cell">
                            @include('partials.load', [
                                'used' => $rep->daily_assignments_count,
                                'cap' => $rep->daily_cap,
                            ])
                        </td>
                        <td class="load-cell">
                            @include('partials.load', [
                                'used' => $rep->monthly_assignments_count,
                                'cap' => $rep->monthly_cap,
                            ])
                        </td>
                        <td class="right num">{{ $rep->open_leads_count }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
