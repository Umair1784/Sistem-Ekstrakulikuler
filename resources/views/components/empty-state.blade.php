@props([
    'icon' => 'bi-inbox',
    'title' => 'Belum ada data',
    'description' => null,
    'actionLabel' => null,
    'actionHref' => null,
])

<div {{ $attributes->merge(['class' => 'ek-empty-state']) }}>
    <div class="ek-empty-state-icon" aria-hidden="true">
        <i class="bi {{ $icon }}"></i>
    </div>
    <h2 class="h6 fw-bold ek-heading mb-1">{{ $title }}</h2>

    @if ($description)
        <p class="small mb-0 mx-auto" style="max-width: 440px; color: var(--ek-text-muted);">
            {{ $description }}
        </p>
    @endif

    @if ($actionLabel && $actionHref)
        <div class="mt-3">
            <a href="{{ $actionHref }}" class="btn btn-primary btn-sm px-3">
                {{ $actionLabel }}
            </a>
        </div>
    @elseif (trim($slot) !== '')
        <div class="mt-3">
            {{ $slot }}
        </div>
    @endif
</div>
