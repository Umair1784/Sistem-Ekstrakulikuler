@extends('layouts.app')

@section('title', 'Dashboard Admin — EkskulKu')

@section('content')
    <h1>Dashboard Admin (Stub)</h1>
    <pre>{{ json_encode($summary, JSON_PRETTY_PRINT) }}</pre>
    <nav>
        <a href="{{ route('akun.index') }}">Akun</a> |
        <a href="{{ route('ekstrakurikuler.index') }}">Ekstrakurikuler</a> |
        <a href="{{ route('pendaftaran.index') }}">Pendaftaran</a> |
        <a href="{{ route('anggota.index') }}">Anggota</a> |
        <a href="{{ route('jadwal.index') }}">Jadwal</a> |
        <a href="{{ route('pengumuman.index') }}">Pengumuman</a> |
        <a href="{{ route('absensi.index') }}">Absensi</a> |
        <a href="{{ route('tagihan.index') }}">Tagihan</a> |
        <a href="{{ route('lomba.index') }}">Lomba</a> |
        <a href="{{ route('prestasi.index') }}">Prestasi</a> |
        <a href="{{ route('rekap.index') }}">Rekap</a>
    </nav>
@endsection
