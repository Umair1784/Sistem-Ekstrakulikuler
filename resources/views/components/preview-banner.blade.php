@props([
    'mode' => 'real',
    'tahunAjaran' => null,
    'viewer' => null,
])

@if ($mode === 'mock')
    <div class="ek-preview-banner px-3 py-2" role="region" aria-label="Banner mode preview lokal">
        <div class="container-fluid d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2 small">
                <span class="badge ek-preview-badge">MODE MOCK — data simulasi</span>
                <strong>
                    MODE PREVIEW LOKAL{{ !empty($tahunAjaran) ? ' (' . $tahunAjaran . ')' : '' }}
                </strong>

                @if (!empty($viewer))
                    <span class="d-none d-md-inline">
                        — Aktif: <strong>{{ $viewer['nama'] }}</strong> ({{ str_replace('_', ' ', $viewer['role']) }})
                    </span>
                @endif

                @if (Route::has('preview.reset'))
                    <form method="POST" action="{{ route('preview.reset') }}" class="d-inline ms-1">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-dark py-0 px-2">
                            <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset Preview
                        </button>
                    </form>
                @endif
            </div>

            @if (Route::has('preview.login'))
                <div class="d-flex flex-wrap align-items-center gap-1 small">
                    <span class="me-1 fw-semibold">Ganti role cepat:</span>
                    @foreach (['admin' => 'Admin', 'pembina' => 'Pembina', 'siswa' => 'Siswa', 'orang_tua' => 'Orang Tua'] as $roleKey => $roleLabel)
                        @php($isCurrentRole = ($viewer['role'] ?? null) === $roleKey)
                        <form method="POST" action="{{ route('preview.login') }}" class="d-inline">
                            @csrf
                            <input type="hidden" name="role" value="{{ $roleKey }}">
                            <button
                                type="submit"
                                class="btn btn-sm py-0 px-2 {{ $isCurrentRole ? 'btn-ek-accent' : 'btn-primary' }}"
                                @if ($isCurrentRole) aria-current="true" @endif
                            >
                                {{ $roleLabel }}
                            </button>
                        </form>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endif
