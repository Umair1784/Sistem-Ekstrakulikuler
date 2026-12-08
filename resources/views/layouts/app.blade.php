<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'EkskulKu Preview')</title>
</head>
<body>
    @if (($mode ?? 'real') === 'mock')
        <div style="background:#fff3cd;border:1px solid #ffe69c;padding:8px 12px;margin-bottom:12px;">
            <strong>MODE PREVIEW LOKAL ({{ $tahunAjaran ?? '' }})</strong>
            @if (!empty($viewer))
                — Login sebagai: <strong>{{ $viewer['nama'] }}</strong> ({{ $viewer['role'] }})
                <form method="POST" action="{{ route('logout') }}" style="display:inline;margin-left:8px;">
                    @csrf
                    <button type="submit">Logout</button>
                </form>
            @endif
            <form method="POST" action="{{ route('preview.reset') }}" style="display:inline;margin-left:8px;">
                @csrf
                <button type="submit">Reset Preview</button>
            </form>
            <div style="margin-top:6px;">
                Ganti role cepat:
                @foreach (['admin' => 'Admin', 'pembina' => 'Pembina', 'siswa' => 'Siswa', 'orang_tua' => 'Orang Tua'] as $roleKey => $roleLabel)
                    <form method="POST" action="{{ route('preview.login') }}" style="display:inline;">
                        @csrf
                        <input type="hidden" name="role" value="{{ $roleKey }}">
                        <button type="submit">{{ $roleLabel }}</button>
                    </form>
                @endforeach
            </div>
        </div>
    @endif

    @if (session('success'))
        <div style="background:#d1e7dd;border:1px solid #badbcc;padding:8px 12px;margin-bottom:12px;">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div style="background:#f8d7da;border:1px solid #f5c2c7;padding:8px 12px;margin-bottom:12px;">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <main>
        @yield('content')
    </main>
</body>
</html>
