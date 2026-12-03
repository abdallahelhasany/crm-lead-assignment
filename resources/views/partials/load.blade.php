@php
    $cap = $cap ?? null;
    $used = (int) $used;
    $over = $cap !== null && $used >= $cap;
    $percent = $cap !== null && $cap > 0 ? min(100, (int) round($used / $cap * 100)) : 0;
@endphp

<div class="load">
    <div class="load-bar {{ $over ? 'is-over' : '' }}">
        <span style="width: {{ $percent }}%"></span>
    </div>
    <span class="load-text num">{{ $used }}<span class="load-cap">/{{ $cap ?? '∞' }}</span></span>
</div>
