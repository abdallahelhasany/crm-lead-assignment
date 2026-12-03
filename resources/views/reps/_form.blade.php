@csrf

<div class="form-grid">
    <div class="field">
        <label for="name">Name</label>
        <input id="name" name="name" value="{{ old('name', $rep->name) }}" required maxlength="120">
    </div>
    <div class="field">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $rep->email) }}" required maxlength="190">
    </div>
</div>

<div class="form-grid">
    <div class="field">
        <label for="phone">Phone</label>
        <input id="phone" name="phone" value="{{ old('phone', $rep->phone) }}" maxlength="32">
    </div>
    <div class="field">
        <label for="role">Role</label>
        <select id="role" name="role">
            @foreach ($roles as $value => $label)
                <option value="{{ $value }}" @selected(old('role', $rep->role?->value) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="form-grid">
    <div class="field">
        <label for="availability">Availability</label>
        <select id="availability" name="availability">
            @foreach ($availabilities as $value => $label)
                <option value="{{ $value }}" @selected(old('availability', $rep->availability?->value) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="daily_cap">Daily cap</label>
        <input id="daily_cap" name="daily_cap" type="number" min="1" max="999" value="{{ old('daily_cap', $rep->daily_cap) }}">
        <p class="hint">Empty means no daily limit.</p>
    </div>
</div>

<div class="form-grid">
    <div class="field">
        <label for="monthly_cap">Monthly cap</label>
        <input id="monthly_cap" name="monthly_cap" type="number" min="1" max="9999" value="{{ old('monthly_cap', $rep->monthly_cap) }}">
        <p class="hint">Empty means no monthly limit.</p>
    </div>
    <div class="field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" @if (! $rep->exists) required @endif>
        <p class="hint">{{ $rep->exists ? 'Leave empty to keep the current password.' : 'At least 8 characters.' }}</p>
    </div>
</div>

<div class="field">
    <label for="password_confirmation">Confirm password</label>
    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password">
</div>

<div class="form-actions">
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
    <a class="btn btn-quiet" href="{{ route('team.index') }}">Cancel</a>
</div>
