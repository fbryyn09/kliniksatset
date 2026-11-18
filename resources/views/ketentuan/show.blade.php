@extends('layouts.public')

@section('title', ($dokumen['judul'] ?? 'Syarat dan Ketentuan') . ' - Klinik Umum')

@section('content')

    <section class="public-hero mb-4">
        <span class="public-eyebrow">
            <i class="bi bi-file-earmark-text"></i>
            Dokumen Resmi
        </span>

        <h1>{{ $dokumen['judul'] ?? 'Syarat dan Ketentuan' }}</h1>

        <p>{{ $dokumen['ringkasan'] ?? '' }}</p>

        <div class="d-flex flex-wrap gap-2 mt-3">
            <span class="badge bg-light text-dark border">
                Versi: {{ $versi }}
            </span>
            @if (!empty($dokumen['berlaku_mulai']))
                <span class="badge bg-light text-dark border">
                    Berlaku mulai: {{ $dokumen['berlaku_mulai'] }}
                </span>
            @endif
        </div>
    </section>

    <div class="public-card">
        <div class="public-card-body">

            @foreach (($dokumen['bagian'] ?? []) as $bagian)
                <section id="{{ $bagian['id'] ?? '' }}" class="mb-5">
                    <h2 class="h4 mb-2">{{ $bagian['judul'] ?? '' }}</h2>

                    @if (!empty($bagian['sasaran']))
                        <p class="text-muted">{{ $bagian['sasaran'] }}</p>
                    @endif

                    <ol class="ps-3 mb-0">
                        @foreach (($bagian['poin'] ?? []) as $poin)
                            <li class="mb-2">{{ $poin }}</li>
                        @endforeach
                    </ol>
                </section>
            @endforeach

            @if (!empty($dokumen['catatan']))
                <div class="alert alert-info mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    {{ $dokumen['catatan'] }}
                </div>
            @endif

        </div>
    </div>

@endsection
