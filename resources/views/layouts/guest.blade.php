<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'EkskulKu')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="ek-body ek-guest-body d-flex flex-column min-vh-100">
    @if (($mode ?? 'real') === 'mock')
        <div class="ek-preview-banner px-3 py-2">
            <div class="container-fluid d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2 small">
                    <span class="badge ek-preview-badge">PREVIEW</span>
                    <strong>MODE PREVIEW LOKAL ({{ $tahunAjaran ?? '' }})</strong>
                    <form method="POST" action="{{ route('preview.reset') }}" class="d-inline ms-1">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-dark py-0 px-2">Reset Preview</button>
                    </form>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-1 small">
                    <span class="me-1">Masuk cepat role:</span>
                    @foreach (['admin' => 'Admin', 'pembina' => 'Pembina', 'siswa' => 'Siswa', 'orang_tua' => 'Orang Tua'] as $roleKey => $roleLabel)
                        <form method="POST" action="{{ route('preview.login') }}" class="d-inline">
                            @csrf
                            <input type="hidden" name="role" value="{{ $roleKey }}">
                            <button type="submit" class="btn btn-sm btn-primary py-0 px-2">{{ $roleLabel }}</button>
                        </form>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <main class="flex-grow-1 d-flex flex-column">
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
