<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'EkskulKu')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="ek-body">
    @if (($mode ?? 'real') === 'mock')
        <div class="ek-preview-banner px-3 py-2 mb-3">
            <div class="container-fluid d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2 small">
                    <strong>MODE PREVIEW LOKAL ({{ $tahunAjaran ?? '' }})</strong>
                    @if (!empty($viewer))
                        <span>— Login sebagai: <strong>{{ $viewer['nama'] }}</strong> ({{ $viewer['role'] }})</span>
                        <form method="POST" action="{{ route('logout') }}" class="d-inline ms-1">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-dark py-0 px-2">Logout</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('preview.reset') }}" class="d-inline ms-1">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2">Reset Preview</button>
                    </form>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-1 small">
                    <span class="me-1">Ganti role cepat:</span>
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

    <main class="container py-3">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
