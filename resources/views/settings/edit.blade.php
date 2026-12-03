@extends('layouts.app')

@section('title', 'Settings')
@section('heading', 'Routing settings')
@section('lede', 'The SLA window applies to new assignments. Caps here are only the defaults offered when a rep is created.')
@section('actions')
    <a class="btn btn-quiet" href="{{ route('team.index') }}">Team</a>
@endsection

@section('content')
    @if (session('new_api_key'))
        <div class="alert alert-warn">
            <strong>Copy this key now.</strong>
            <span class="alert-detail">It is stored as a hash, so it cannot be shown again.</span>
            <code class="code key-box">{{ session('new_api_key') }}</code>
        </div>
    @endif

    <div class="grid grid-main">
        <section class="card">
            <div class="card-head">
                <h2 class="card-title">SLA and caps</h2>
            </div>
            <form method="post" action="{{ route('settings.update') }}">
                @csrf
                @method('put')
                <div class="field">
                    <label for="sla_minutes">First-contact SLA (minutes)</label>
                    <input id="sla_minutes" name="sla_minutes" type="number" min="1" max="1440" value="{{ old('sla_minutes', $settings['sla_minutes']) }}" required>
                    <p class="hint">The clock starts when a lead is assigned and stops on first contact.</p>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="default_daily_cap">Default daily cap</label>
                        <input id="default_daily_cap" name="default_daily_cap" type="number" min="1" max="999" value="{{ old('default_daily_cap', $settings['default_daily_cap']) }}" required>
                    </div>
                    <div class="field">
                        <label for="default_monthly_cap">Default monthly cap</label>
                        <input id="default_monthly_cap" name="default_monthly_cap" type="number" min="1" max="9999" value="{{ old('default_monthly_cap', $settings['default_monthly_cap']) }}" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Save settings</button>
            </form>
        </section>

        <section class="card">
            <div class="card-head">
                <h2 class="card-title">API keys</h2>
                <span class="meta">POST /api/v1/leads</span>
            </div>

            <form method="post" action="{{ route('settings.keys.store') }}" class="inline-form key-form">
                @csrf
                <input name="name" placeholder="Key label, e.g. website form" required maxlength="80">
                <button type="submit" class="btn btn-secondary">Create key</button>
            </form>

            @if ($apiKeys->isEmpty())
                <x-empty title="No keys yet" hint="Create one for the website form or a partner integration." />
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                        <tr><th>Label</th><th>Created</th><th>Last used</th><th></th></tr>
                        </thead>
                        <tbody>
                        @foreach ($apiKeys as $key)
                            <tr>
                                <td>{{ $key->name }}</td>
                                <td class="num">{{ $key->created_at?->format('j M Y') }}</td>
                                <td class="num">{{ $key->last_used_at?->diffForHumans(short: true) ?? 'Never' }}</td>
                                <td class="right">
                                    <form method="post" action="{{ route('settings.keys.destroy', $key) }}" class="inline-form" onsubmit="return confirm('Revoke this key? Requests using it start failing immediately.');">
                                        @csrf
                                        @method('delete')
                                        <button type="submit" class="btn btn-quiet btn-sm danger-text">Revoke</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <p class="hint">Send the key as a Bearer token in the Authorization header, or in the <code class="code">X-Api-Key</code> header. Only the SHA-256 hash is stored.</p>
        </section>
    </div>
@endsection
