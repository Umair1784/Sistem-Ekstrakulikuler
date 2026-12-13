@extends('layouts.app')

@section('title', 'Pembayaran Tagihan — EkskulKu')

@section('content')
    <h1>Riwayat Pembayaran Tagihan #{{ $tagihan['id_tagihan'] }} (Stub)</h1>
    <p><a href="{{ route('tagihan.index') }}">Kembali ke Daftar Tagihan</a></p>

    <div>
        <p>Siswa: <strong>{{ $tagihan['nama_siswa'] }}</strong> | Ekskul: {{ $tagihan['nama_ekskul'] }}</p>
        <p>
            Jenis: {{ $tagihan['jenis_tagihan'] }} ({{ $tagihan['periode'] }}) |
            Nominal: {{ $tagihan['nominal'] }} |
            Terverifikasi: {{ $tagihan['total_terverifikasi'] }} |
            Sisa: {{ $tagihan['sisa_tagihan'] }} |
            Status: <strong>{{ $tagihan['status_tagihan'] }}</strong>
        </p>
    </div>

    @if (($viewer['role'] ?? null) === 'admin' && !empty($options['metode_pembayaran']))
        <hr>
        <h2>Catat Pembayaran</h2>
        <form method="POST" action="{{ route('pembayaran.store', ['tagihan' => $tagihan['id_tagihan']]) }}">
            @csrf
            <div>
                <label for="jumlah_bayar">Jumlah Bayar</label>
                <input id="jumlah_bayar" type="text" name="jumlah_bayar" value="{{ old('jumlah_bayar') }}" required>
            </div>
            <div>
                <label for="metode_pembayaran">Metode</label>
                <select id="metode_pembayaran" name="metode_pembayaran" required>
                    @foreach ($options['metode_pembayaran'] as $opt)
                        <option value="{{ $opt['value'] }}" @selected(old('metode_pembayaran') === $opt['value'])>
                            {{ $opt['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tanggal_bayar">Tanggal Bayar (opsional)</label>
                <input id="tanggal_bayar" type="datetime-local" name="tanggal_bayar" value="{{ old('tanggal_bayar') }}">
            </div>
            <div>
                <label for="keterangan">Keterangan</label>
                <input id="keterangan" type="text" name="keterangan" value="{{ old('keterangan') }}">
            </div>
            <button type="submit">Catat Pembayaran</button>
        </form>
    @endif

    <hr>
    <h2>Daftar Pembayaran</h2>
    @if ($rows === [])
        <p>Belum ada catatan pembayaran.</p>
    @else
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tanggal Bayar</th>
                    <th>Jumlah</th>
                    <th>Metode</th>
                    <th>Status</th>
                    <th>Verifikator</th>
                    <th>Keterangan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row['id_pembayaran'] }}</td>
                        <td>{{ $row['tanggal_bayar'] }}</td>
                        <td>{{ $row['jumlah_bayar'] }}</td>
                        <td>{{ $row['metode_pembayaran'] }}</td>
                        <td>{{ $row['status_verifikasi'] }}</td>
                        <td>{{ $row['id_verifikator'] ?? '-' }}</td>
                        <td>{{ $row['keterangan'] ?? '-' }}</td>
                        <td>
                            @if (($viewer['role'] ?? null) === 'admin' && $row['status_verifikasi'] === 'menunggu')
                                <form method="POST" action="{{ route('pembayaran.verifikasi', ['pembayaran' => $row['id_pembayaran']]) }}" style="display:inline;">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="keputusan" value="terverifikasi">
                                    <button type="submit">Verifikasi</button>
                                </form>
                                <form method="POST" action="{{ route('pembayaran.verifikasi', ['pembayaran' => $row['id_pembayaran']]) }}" style="display:inline;">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="keputusan" value="ditolak">
                                    <button type="submit">Tolak</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
