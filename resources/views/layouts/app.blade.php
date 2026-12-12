<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'EkskulKu')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="ek-body d-flex flex-column min-vh-100">
    @php
        $resolvedMode = $mode ?? 'real';
        $resolvedTahunAjaran = $tahunAjaran ?? config('ekskulku.tahun_ajaran');
        $resolvedViewer = $viewer ?? null;
        $resolvedAnakAktif = $anakAktif ?? null;
    @endphp

    <x-preview-banner
        :mode="$resolvedMode"
        :tahun-ajaran="$resolvedTahunAjaran"
        :viewer="$resolvedViewer"
    />

    <div class="ek-app-shell">
        <x-sidebar
            :viewer="$resolvedViewer"
            :tahun-ajaran="$resolvedTahunAjaran"
        />

        <div class="ek-app-main">
            <x-navbar
                :viewer="$resolvedViewer"
                :tahun-ajaran="$resolvedTahunAjaran"
                :anak-aktif="$resolvedAnakAktif"
            />

            <main class="ek-app-content px-3 px-md-4 py-4">
                @if (session('success'))
                    <x-alert type="success" class="mb-3">
                        {{ session('success') }}
                    </x-alert>
                @endif

                @if (session('warning'))
                    <x-alert type="warning" class="mb-3">
                        {{ session('warning') }}
                    </x-alert>
                @endif

                @if (session('info'))
                    <x-alert type="info" class="mb-3">
                        {{ session('info') }}
                    </x-alert>
                @endif

                @if ($errors->any())
                    <x-alert
                        type="danger"
                        title="Periksa kembali data Anda"
                        :messages="$errors->all()"
                        :dismissible="false"
                        class="mb-3"
                    />
                @endif

                @yield('content')
            </main>

            <footer class="ek-app-footer px-3 px-md-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span>EkskulKu — Sistem Informasi Ekstrakurikuler Sekolah</span>
                @if (!empty($resolvedTahunAjaran))
                    <span>Tahun Ajaran {{ $resolvedTahunAjaran }}</span>
                @endif
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
