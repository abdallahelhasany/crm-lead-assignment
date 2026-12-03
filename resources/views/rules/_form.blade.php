@csrf

<div class="form-grid">
    <div class="field">
        <label for="name">Rule name</label>
        <input id="name" name="name" value="{{ old('name', $rule->name) }}" required maxlength="120">
    </div>
    <div class="field">
        <label for="priority">Priority</label>
        <input id="priority" name="priority" type="number" min="1" max="999" value="{{ old('priority', $rule->priority) }}" required>
        <p class="hint">Lower numbers run first. Use the arrows on the list to reorder.</p>
    </div>
</div>

<div class="form-grid">
    <div class="field">
        <label for="field">Match on</label>
        <select id="field" name="field">
            @foreach ($fields as $value => $label)
                <option value="{{ $value }}" @selected(old('field', $rule->field?->value) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="operator">Comparison</label>
        <select id="operator" name="operator">
            @foreach ($operators as $value => $label)
                <option value="{{ $value }}" @selected(old('operator', $rule->operator?->value) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="field">
    <label for="value">Values</label>
    <input id="value" name="value" value="{{ old('value', $rule->value) }}" maxlength="255" placeholder="cairo, giza">
    <p class="hint">Separate several values with commas. Leave empty when the rule matches any lead.</p>
</div>

<div class="form-grid">
    <div class="field">
        <label for="strategy">Strategy</label>
        <select id="strategy" name="strategy">
            @foreach ($strategies as $value => $label)
                <option value="{{ $value }}" @selected(old('strategy', $rule->strategy?->value) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="fixed_user_id">Fixed rep</label>
        <select id="fixed_user_id" name="fixed_user_id">
            <option value="">Only for the fixed strategy</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}" @selected((int) old('fixed_user_id', $rule->fixed_user_id) === $user->id)>{{ $user->name }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="field">
    <label>Rep pool</label>
    <div class="checkbox-grid">
        @foreach ($users as $user)
            <label class="check">
                <input type="checkbox" name="pool[]" value="{{ $user->id }}"
                       @checked(in_array($user->id, old('pool', $rule->pool->pluck('id')->all()), false))>
                <span>{{ $user->name }} <span class="muted">· {{ $user->availability->label() }}</span></span>
            </label>
        @endforeach
    </div>
    <p class="hint">Leave every box empty to let the rule use every active rep.</p>
</div>

<label class="check">
    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $rule->is_active ?? true))>
    <span>Active</span>
</label>

<div class="form-actions">
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
    <a class="btn btn-quiet" href="{{ route('rules.index') }}">Cancel</a>
</div>
