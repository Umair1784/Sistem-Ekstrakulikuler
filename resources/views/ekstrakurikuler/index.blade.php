@extends('layouts.app')

@section('title', 'Katalog Ekstrakurikuler — EkskulKu')

@section('content')
    @php
        $rows = $rows ?? [];
        $totalCount = count($rows);
        $isAdmin = ($viewer['role'] ?? null) === 'admin';
    @endphp

    <x-page-header
        title="Katalog Ekstrakurikuler"
        subtitle="Jelajahi kegiatan ekstrakurikuler, pembina, visi, dan misi setiap program."
    >
        @if ($isAdmin)
            <x-slot:actions>
                <a href="{{ route('ekstrakurikuler.create') }}" class="btn btn-primary btn-sm px-3 d-inline-flex align-items-center gap-1">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Tambah Ekstrakurikuler</span>
                </a>
            </x-slot:actions>
        @endif
    </x-page-header>

    <section aria-label="Ringkasan katalog ekstrakurikuler" class="mb-4">
        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-2">
            <div class="col">
                <x-stat-card
                    label="Total Ekstrakurikuler"
                    :value="$totalCount"
                    icon="bi-stars"
                    tone="primary"
                    hint="Jumlah program dalam katalog"
                />
            </div>
        </div>
    </section>

    <section aria-label="Daftar ekstrakurikuler">
        @if ($rows === [])
            <x-empty-state
                icon="bi-stars"
                title="Belum ada ekstrakurikuler"
                description="Daftar program ekstrakurikuler belum tersedia."
            />
        @else
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
                @foreach ($rows as $row)
                    <div class="col">
                        <article class="ek-card h-100">
                            <div class="p-3 p-lg-4 h-100 d-flex flex-column">
                                <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                                    <div class="min-w-0">
                                        <h2 class="h5 fw-bold ek-heading mb-1">{{ $row['nama_ekskul'] ?? 'Nama tidak tersedia' }}</h2>
                                        <div class="small d-flex align-items-center gap-1" style="color: var(--ek-text-muted);">
                                            <i class="bi bi-person-workspace" aria-hidden="true"></i>
                                            <span>{{ $row['nama_pembina'] ?? 'Pembina belum tersedia' }}</span>
                                        </div>
                                    </div>
                                    <x-badge
                                        :label="'ID ' . ($row['id_ekskul'] ?? '—')"
                                        variant="midnight"
                                        icon="bi-hash"
                                    />
                                </div>

                                <p class="small mb-3" style="color: var(--ek-text-muted);">
                                    {{ $row['deskripsi'] ?? 'Belum ada deskripsi.' }}
                                </p>

                                <div class="mt-auto">
                                    @if (!empty($row['visi']))
                                        <div class="border-top pt-3 mb-3">
                                            <h3 class="small fw-bold ek-heading mb-1">Visi</h3>
                                            <p class="small mb-0">{{ $row['visi'] }}</p>
                                        </div>
                                    @endif

                                    @if (!empty($row['misi']))
                                        <div @if (empty($row['visi'])) class="border-top pt-3" @endif>
                                            <h3 class="small fw-bold ek-heading mb-1">Misi</h3>
                                            <p class="small mb-0">{{ $row['misi'] }}</p>
                                        </div>
                                    @endif

                                    @if ($isAdmin && !empty($row['id_ekskul']))
                                        <div class="border-top mt-3 pt-3 d-flex justify-content-end">
                                            <a
                                                href="{{ route('ekstrakurikuler.edit', ['ekskul' => $row['id_ekskul']]) }}"
                                                class="btn btn-outline-primary btn-sm px-3 d-inline-flex align-items-center gap-1"
                                            >
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                <span>Edit</span>
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
