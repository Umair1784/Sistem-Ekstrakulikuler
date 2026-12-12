@props([
    'type' => 'info',
    'title' => null,
    'messages' => [],
    'dismissible' => true,
])

@php
    $allowedTypes = ['success', 'danger', 'warning', 'info'];
    $resolvedType = in_array($type, $allowedTypes, true) ? $type : 'info';

    $icons = [
        'success' => 'bi-check-circle-fill',
        'danger' => 'bi-exclamation-triangle-fill',
        'warning' => 'bi-exclamation-circle-fill',
        'info' => 'bi-info-circle-fill',
    ];

    $messageList = is_array($messages)
        ? array_values(array_filter($messages, static fn ($msg): bool => is_string($msg) && trim($msg) !== ''))
        : [];
@endphp

<div
    {{ $attributes->merge([
        'class' => "alert ek-alert ek-alert-{$resolvedType}" . ($dismissible ? ' alert-dismissible fade show' : ''),
        'role' => 'alert',
    ]) }}
>
    <div class="d-flex align-items-start gap-2">
        <i class="bi {{ $icons[$resolvedType] }} flex-shrink-0 mt-1" aria-hidden="true"></i>
        <div class="flex-grow-1 min-w-0 small">
            @if ($title)
                <div class="fw-bold mb-1">{{ $title }}</div>
            @endif

            @if (count($messageList) === 1)
                <div>{{ $messageList[0] }}</div>
            @elseif (count($messageList) > 1)
                <ul class="mb-0 ps-3">
                    @foreach ($messageList as $msg)
                        <li>{{ $msg }}</li>
                    @endforeach
                </ul>
            @endif

            @if (trim($slot) !== '')
                <div>{{ $slot }}</div>
            @endif
        </div>
    </div>

    @if ($dismissible)
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    @endif
</div>
