@extends('layouts.app')

@section('title', $lead->name)
@section('heading', $lead->name)
@section('lede')
    {{ collect([$lead->company, $lead->region, $lead->source])->filter()->implode(' · ') ?: 'No company, region or source recorded' }}
@endsection
@section('actions')
    <a class="btn btn-quiet" href="{{ route('leads.index') }}">Back to leads</a>
    @if ($lead->isWaiting() && auth()->user()->canRouteLeads())
        <form method="post" action="{{ route('leads.retry', $lead) }}">
            @csrf
            <button type="submit" class="btn btn-secondary">Try the rules again</button>
        </form>
    @endif
    @if (! $lead->isContacted() && $lead->status->isOpen() && auth()->user()->can('contact', $lead))
        <form method="post" action="{{ route('leads.contact', $lead) }}">
            @csrf
            <button type="submit" class="btn btn-primary">Log first contact</button>
        </form>
    @endif
@endsection

@section('content')
    <div class="grid grid-detail">
        <div class="stack">
            <section class="card">
                <div class="card-head">
                    <h2 class="card-title">Lead</h2>
                    <x-badge :tone="$lead->status->tone()">{{ $lead->status->label() }}</x-badge>
                </div>

                <dl class="facts">
                    <div><dt>Email</dt><dd>{{ $lead->email ?? '—' }}</dd></div>
                    <div><dt>Phone</dt><dd>{{ $lead->phone ?? '—' }}</dd></div>
                    <div><dt>Company</dt><dd>{{ $lead->company ?? '—' }}</dd></div>
                    <div><dt>Region</dt><dd>{{ $lead->region ?? '—' }}</dd></div>
                    <div><dt>Source</dt><dd>{{ $lead->source ?? '—' }}</dd></div>
                    <div><dt>Product</dt><dd>{{ $lead->product ?? '—' }}</dd></div>
                    <div><dt>Received</dt><dd>{{ $lead->created_at?->format('j M Y, H:i') }}</dd></div>
                    <div><dt>Reference</dt><dd class="num">#{{ $lead->getKey() }}</dd></div>
                </dl>

                @if ($lead->message)
                    <div class="note">
                        <p class="note-label">What they asked for</p>
                        <p>{{ $lead->message }}</p>
                    </div>
                @endif

                @if (data_get($lead->meta, 'closing_note'))
                    <div class="note">
                        <p class="note-label">Closing note</p>
                        <p>{{ data_get($lead->meta, 'closing_note') }}</p>
                    </div>
                @endif
            </section>

            <section class="card">
                <div class="card-head">
                    <h2 class="card-title">Assignment history</h2>
                    <span class="meta">{{ $lead->events->count() }} {{ \Illuminate\Support\Str::plural('event', $lead->events->count()) }}</span>
                </div>

                @if ($lead->events->isEmpty())
                    <x-empty title="Nothing recorded yet" hint="The first assignment will show up here with the rule that fired." />
                @else
                    <ol class="timeline">
                        @foreach ($lead->events as $event)
                            <li>
                                <span class="dot tone-{{ $event->type->tone() }}"></span>
                                <div class="timeline-head">
                                    <span class="timeline-title">{{ $event->headline() }}</span>
                                    <span class="timeline-time num">{{ $event->created_at?->format('j M, H:i') }}</span>
                                </div>
                                <p class="timeline-who">
                                    @if ($event->toUser)
                                        {{ $event->fromUser ? $event->fromUser->name.' → ' : '' }}{{ $event->toUser->name }}
                                    @elseif ($event->fromUser)
                                        {{ $event->fromUser->name }} → waiting queue
                                    @else
                                        Waiting queue
                                    @endif
                                    @if ($event->actor)
                                        <span class="muted">· by {{ $event->actor->name }}</span>
                                    @else
                                        <span class="muted">· by the router</span>
                                    @endif
                                    @if ($event->rule)
                                        <span class="muted">· rule "{{ $event->rule->name }}"</span>
                                    @endif
                                </p>
                                <p class="timeline-reason">{{ $event->reason }}</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        <div class="stack">
            <section class="card">
                <div class="card-head">
                    <h2 class="card-title">First-contact SLA</h2>
                    <x-badge :tone="$lead->slaTone()">{{ $lead->slaLabel() }}</x-badge>
                </div>
                <dl class="facts facts-tight">
                    <div><dt>Due</dt><dd>{{ $lead->sla_due_at?->format('j M, H:i') ?? '—' }}</dd></div>
                    <div><dt>First contact</dt><dd>{{ $lead->first_contacted_at?->format('j M, H:i') ?? 'Not yet' }}</dd></div>
                    <div><dt>Escalations</dt><dd class="num">{{ $lead->escalation_level }}</dd></div>
                    <div><dt>Breached at</dt><dd>{{ $lead->sla_breached_at?->format('j M, H:i') ?? '—' }}</dd></div>
                </dl>
                @if ($lead->isWaiting())
                    <p class="hint">The clock is not running while the lead has no owner.</p>
                @endif
            </section>

            <section class="card">
                <div class="card-head">
                    <h2 class="card-title">Owner</h2>
                </div>
                @if ($lead->assignee)
                    <div class="owner-block">
                        <x-avatar :user="$lead->assignee" />
                        <div>
                            <p class="owner-name">{{ $lead->assignee->name }}</p>
                            <p class="meta">{{ $lead->assignee->role->label() }} · {{ $lead->assignee->availability->label() }}</p>
                        </div>
                    </div>
                    <p class="meta">Assigned {{ $lead->assigned_at?->format('j M, H:i') }}</p>
                @else
                    <p class="muted">Nobody owns this lead yet.</p>
                    @if ($lead->unassigned_reason)
                        <p class="reason-block">{{ $lead->unassigned_reason }}</p>
                    @endif
                @endif
            </section>

            @can('reassign', $lead)
                <section class="card">
                    <div class="card-head">
                        <h2 class="card-title">Reassign</h2>
                        <span class="meta">Reason is required</span>
                    </div>

                    <form method="post" action="{{ route('leads.reassign', $lead) }}">
                        @csrf
                        <div class="field">
                            <label for="user_id">Rep</label>
                            <select id="user_id" name="user_id" required>
                                <option value="">Choose a rep</option>
                                @foreach ($reps as $rep)
                                    <option value="{{ $rep->id }}" @selected((int) old('user_id') === $rep->id)>
                                        {{ $rep->name }} · {{ $rep->availability->label() }} · {{ $rep->daily_assignments_count ?? 0 }}/{{ $rep->daily_cap ?? '∞' }} today
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="reason">Why</label>
                            <textarea id="reason" name="reason" rows="3" required minlength="10" maxlength="500" placeholder="Handing over because the client asked for a call after 6pm.">{{ old('reason') }}</textarea>
                        </div>
                        <label class="check">
                            <input type="checkbox" name="override_cap" value="1" @checked(old('override_cap'))>
                            <span>Assign even if the rep is at their cap</span>
                        </label>
                        <button type="submit" class="btn btn-secondary btn-block">Move the lead</button>
                    </form>
                </section>
            @endcan

            @can('close', $lead)
                @if ($lead->status->isOpen() || $lead->status === \App\Enums\LeadStatus::Unassigned)
                    <section class="card">
                        <div class="card-head">
                            <h2 class="card-title">Close the lead</h2>
                        </div>
                        <form method="post" action="{{ route('leads.close', $lead) }}">
                            @csrf
                            <div class="field">
                                <label for="close_status">Outcome</label>
                                <select id="close_status" name="status">
                                    <option value="converted">Converted</option>
                                    <option value="lost">Lost</option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="note">Note</label>
                                <textarea id="note" name="note" rows="2" maxlength="500" placeholder="Optional, kept on the lead.">{{ old('note') }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-secondary btn-block">Save outcome</button>
                        </form>
                    </section>
                @endif
            @endcan
        </div>
    </div>
@endsection
