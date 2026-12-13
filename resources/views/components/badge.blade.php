@props([
    'status' => null,
    'label' => null,
    'variant' => null,
    'icon' => null,
])

@php
    $normalized = is_string($status) ? strtolower(trim($status)) : '';

    $statusMap = [
        // Status akun
        'aktif' => ['variant' => 'success', 'label' => 'Aktif', 'icon' => 'bi-check-circle-fill'],
        'nonaktif' => ['variant' => 'secondary', 'label' => 'Nonaktif', 'icon' => 'bi-slash-circle'],

        // Status pendaftaran & pembayaran
        'menunggu' => ['variant' => 'warning', 'label' => 'Menunggu', 'icon' => 'bi-hourglass-split'],
        'disetujui' => ['variant' => 'success', 'label' => 'Disetujui', 'icon' => 'bi-check-circle-fill'],
        'ditolak' => ['variant' => 'danger', 'label' => 'Ditolak', 'icon' => 'bi-x-circle-fill'],
        'terverifikasi' => ['variant' => 'success', 'label' => 'Terverifikasi', 'icon' => 'bi-patch-check-fill'],

        // Status absensi
        'menunggu_verifikasi' => ['variant' => 'warning', 'label' => 'Menunggu Verifikasi', 'icon' => 'bi-clock-history'],
        'hadir' => ['variant' => 'success', 'label' => 'Hadir', 'icon' => 'bi-check-lg'],
        'izin' => ['variant' => 'info', 'label' => 'Izin', 'icon' => 'bi-envelope-paper'],
        'sakit' => ['variant' => 'warning', 'label' => 'Sakit', 'icon' => 'bi-bandaid'],
        'alfa' => ['variant' => 'danger', 'label' => 'Alfa', 'icon' => 'bi-x-lg'],

        // Status tagihan
        'belum_lunas' => ['variant' => 'danger', 'label' => 'Belum Lunas', 'icon' => 'bi-exclamation-circle'],
        'sebagian' => ['variant' => 'warning', 'label' => 'Sebagian', 'icon' => 'bi-pie-chart'],
        'lunas' => ['variant' => 'success', 'label' => 'Lunas', 'icon' => 'bi-check-all'],

        // Role
        'admin' => ['variant' => 'accent', 'label' => 'Admin', 'icon' => 'bi-shield-check'],
        'pembina' => ['variant' => 'midnight', 'label' => 'Pembina', 'icon' => 'bi-person-workspace'],
        'siswa' => ['variant' => 'info', 'label' => 'Siswa', 'icon' => 'bi-mortarboard'],
        'orang_tua' => ['variant' => 'secondary', 'label' => 'Orang Tua', 'icon' => 'bi-people'],
    ];

    $mapped = $statusMap[$normalized] ?? null;
    $allowedVariants = ['success', 'warning', 'danger', 'info', 'midnight', 'accent', 'secondary'];

    $resolvedVariant = $variant ?? ($mapped['variant'] ?? 'secondary');
    if (! in_array($resolvedVariant, $allowedVariants, true)) {
        $resolvedVariant = 'secondary';
    }

    $resolvedLabel = $label
        ?? ($mapped['label'] ?? ($normalized !== '' ? ucwords(str_replace('_', ' ', $normalized)) : '—'));

    $resolvedIcon = $icon ?? ($mapped['icon'] ?? null);
@endphp

<span {{ $attributes->merge(['class' => "ek-badge ek-badge-{$resolvedVariant}"]) }}>
    @if ($resolvedIcon)
        <i class="bi {{ $resolvedIcon }}" aria-hidden="true"></i>
    @endif
    <span>{{ trim($slot) !== '' ? $slot : $resolvedLabel }}</span>
</span>
