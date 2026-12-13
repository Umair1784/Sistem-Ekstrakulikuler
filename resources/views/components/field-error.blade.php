@props([
    'field',
    'bag' => 'default',
])

@error($field, $bag)
    <div {{ $attributes->merge(['class' => 'ek-field-error']) }} role="alert">
        <i class="bi bi-exclamation-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <span>{{ $message }}</span>
    </div>
@enderror
