@props([
    'title',
    'subtitle' => null,
    'backUrl' => null,
    'backLabel' => 'Kembali',
])

<div {{ $attributes->merge(['class' => 'ek-page-header']) }}>
    @if ($backUrl)
        <div class="mb-2">
            <a href="{{ $backUrl }}" class="d-inline-flex align-items-center gap-1 small text-decoration-none fw-semibold">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>{{ $backLabel }}</span>
            </a>
        </div>
    @endif

    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div class="min-w-0">
            <h1 class="ek-page-title">{{ $title }}</h1>
            @if ($subtitle)
                <p class="ek-page-subtitle">{{ $subtitle }}</p>
            @endif
        </div>

        @if (isset($actions) && trim($actions) !== '')
            <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                {{ $actions }}
            </div>
        @elseif (trim($slot) !== '')
            <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                {{ $slot }}
            </div>
        @endif
    </div>
</div>
