@props(['label', 'value', 'hint' => null])

<div class="stat">
    <span class="stat-label">{{ $label }}</span>
    <span class="stat-value">{{ $value }}</span>

    @if ($hint)
        <span class="stat-hint">{{ $hint }}</span>
    @endif
</div>
