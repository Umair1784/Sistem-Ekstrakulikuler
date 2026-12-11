@extends('layouts.app')

@section('title', ($item['id_user'] ? 'Edit Akun' : 'Tambah Akun') . ' — EkskulKu')

@section('content')
    @php($isEdit = $item['id_user'] !== null)

    <h1>{{ $isEdit ? 'Edit Akun' : 'Tambah Akun' }} (Stub)</h1>
    <p><a href="{{ route('akun.index') }}">Kembali ke Daftar Akun</a></p>

    <form method="POST" action="{{ $isEdit ? route('akun.update', ['user' => $item['id_user']]) : route('akun.store') }}">
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        <div>
            <label for="nama">Nama</label>
            <input id="nama" type="text" name="nama" value="{{ old('nama', $item['nama']) }}" required>
        </div>

        <div>
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $item['email']) }}" required>
        </div>

        <div>
            <label for="password">Kata Sandi {{ $isEdit ? '(opsional)' : '' }}</label>
            <input id="password" type="password" name="password" {{ $isEdit ? '' : 'required' }}>
        </div>

        <div>
            <label for="password_confirmation">Konfirmasi Kata Sandi</label>
            <input id="password_confirmation" type="password" name="password_confirmation" {{ $isEdit ? '' : 'required' }}>
        </div>

        <div>
            <label for="role">Role</label>
            @if ($isEdit)
                <input id="role" type="text" value="{{ $item['role'] }}" disabled>
                <input type="hidden" name="role" value="{{ $item['role'] }}">
            @else
                <select id="role" name="role" required>
                    @foreach ($options['role'] as $opt)
                        <option value="{{ $opt['value'] }}" @selected(old('role', $item['role']) === $opt['value'])>
                            {{ $opt['label'] }}
                        </option>
                    @endforeach
                </select>
            @endif
        </div>

        <div>
            <label for="status_akun">Status Akun</label>
            <select id="status_akun" name="status_akun" required>
                @foreach ($options['status_akun'] as $opt)
                    <option value="{{ $opt['value'] }}" @selected(old('status_akun', $item['status_akun']) === $opt['value'])>
                        {{ $opt['label'] }}
                    </option>
                @endforeach
            </select>
        </div>

        <fieldset>
            <legend>Profil</legend>

            <div>
                <label for="profil_nisn">NISN (Siswa)</label>
                <input id="profil_nisn" type="text" name="profil[nisn]" value="{{ old('profil.nisn', $item['profil']['nisn'] ?? '') }}">
            </div>

            <div>
                <label for="profil_kelas">Kelas (Siswa)</label>
                <input id="profil_kelas" type="text" name="profil[kelas]" value="{{ old('profil.kelas', $item['profil']['kelas'] ?? '') }}">
            </div>

            <div>
                <label for="profil_jenis_kelamin">Jenis Kelamin (Siswa)</label>
                <select id="profil_jenis_kelamin" name="profil[jenis_kelamin]">
                    <option value="">-- Pilih --</option>
                    @foreach ($options['jenis_kelamin'] as $opt)
                        <option value="{{ $opt['value'] }}" @selected(old('profil.jenis_kelamin', $item['profil']['jenis_kelamin'] ?? '') === $opt['value'])>
                            {{ $opt['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="profil_id_orangtua">Orang Tua (Siswa)</label>
                <select id="profil_id_orangtua" name="profil[id_orangtua]">
                    <option value="">-- Pilih Orang Tua --</option>
                    @foreach ($options['id_orangtua'] as $opt)
                        <option value="{{ $opt['value'] }}" @selected(old('profil.id_orangtua', $item['profil']['id_orangtua'] ?? '') === $opt['value'])>
                            {{ $opt['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="profil_nomor_hp">Nomor HP (Siswa / Pembina / Orang Tua)</label>
                <input id="profil_nomor_hp" type="text" name="profil[nomor_hp]" value="{{ old('profil.nomor_hp', $item['profil']['nomor_hp'] ?? '') }}">
            </div>

            <div>
                <label for="profil_alamat">Alamat (Siswa / Orang Tua)</label>
                <textarea id="profil_alamat" name="profil[alamat]">{{ old('profil.alamat', $item['profil']['alamat'] ?? '') }}</textarea>
            </div>
        </fieldset>

        <button type="submit">{{ $isEdit ? 'Simpan Perubahan' : 'Buat Akun' }}</button>
    </form>
@endsection
