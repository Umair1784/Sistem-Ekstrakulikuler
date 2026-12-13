@props([
    'label',
    'value' => null,
    'icon' => 'bi-bar-chart',
    'tone' => 'primary',
    'href' => null,
    'hint' => null,
])

@php
    $allowedTones = ['primary', 'accent', 'midnight', 'success', 'warning', 'danger'];
    $resolvedTone = in_array($tone, $allowedTones, true) ? $tone : 'primary';
    $displayValue = $value === null || $value === '' ? '—' : $value;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => 'ek-stat-card ek-stat-card-link d-block text-decoration-none']) }}>
@else
    <div {{ $attributes->merge(['class' => 'ek-stat-card']) }}>
@endif
        <div class="d-flex align-items-start justify-content-between gap-3">
            <div class="min-w-0">
                <div class="ek-stat-label mb-1">{{ $label }}</div>
                <div class="ek-stat-value">{{ $displayValue }}</div>
                @if ($hint)
                    <div class="small mt-1" style="color: var(--ek-text-muted); font-size: 0.76rem;">
                        {{ $hint }}
                    </div>
                @endif
            </div>
            <span class="ek-stat-icon ek-stat-icon-{{ $resolvedTone }}" aria-hidden="true">
                <i class="bi {{ $icon }}"></i>
            </span>
        </div>
@if ($href)
    </a>
@else
    </div>
@endif
