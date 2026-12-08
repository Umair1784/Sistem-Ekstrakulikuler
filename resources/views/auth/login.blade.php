@extends('layouts.app')

@section('title', 'Login — EkskulKu')

@section('content')
    <h1>Masuk EkskulKu (Stub)</h1>

    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <div>
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required>
        </div>
        <div>
            <label for="password">Kata Sandi</label>
            <input id="password" type="password" name="password" required>
        </div>
        <button type="submit">Masuk</button>
    </form>

    @if (($mode ?? 'real') === 'mock' && !empty($previewAccounts))
        <hr>
        <h2>Masuk Cepat Akun Contoh (Preview)</h2>
        <ul>
            @foreach ($previewAccounts as $acc)
                <li>
                    <form method="POST" action="{{ route('preview.login') }}" style="display:inline;">
                        @csrf
                        <input type="hidden" name="id_user" value="{{ $acc['id_user'] }}">
                        <button type="submit">{{ $acc['nama'] }} ({{ $acc['role'] }}) — {{ $acc['email'] }}</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
