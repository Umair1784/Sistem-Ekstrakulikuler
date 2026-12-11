@extends('layouts.app')

@section('title', ucfirst($module) . ' — EkskulKu Stub')

@section('content')
    <h1>Modul {{ ucfirst($module) }} ({{ $action }}) — Stub P0-02</h1>
    <p>Kerangka route dan common view data aktif. Fixture domain penuh akan ditambahkan pada P0-03.</p>
    <p><a href="{{ route('dashboard') }}">Kembali ke Dashboard</a></p>
@endsection
