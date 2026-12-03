@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('page-title', 'Manajemen Pengguna')
@section('page-subtitle', 'Kelola status akun, blokir, password, dan 2FA')

@section('content')

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i>
            {{ session('success') }}

            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i>
            {{ session('error') }}

            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('password_sementara'))
        <div class="alert alert-warning">
            <h6 class="fw-bold mb-1">
                <i class="bi bi-key me-1"></i> Password sementara (tampil sekali)
            </h6>
            <code class="fs-6">{{ session('password_sementara') }}</code>
            <div class="small mt-1">
                Sampaikan kepada pengguna. Pengguna wajib mengganti password setelah login.
            </div>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Akun</div>
                    <div class="fs-4 fw-bold">{{ $statistik['total'] }}</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Aktif</div>
                    <div class="fs-4 fw-bold text-success">{{ $statistik['aktif'] }}</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Diblokir</div>
                    <div class="fs-4 fw-bold text-danger">{{ $statistik['diblokir'] }}</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Terkunci Sementara</div>
                    <div class="fs-4 fw-bold text-warning">{{ $statistik['terkunci'] }}</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">2FA Aktif</div>
                    <div class="fs-4 fw-bold text-primary">{{ $statistik['dua_faktor'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <form action="{{ route('pengguna.index') }}" method="GET" class="row g-2 align-items-center">
                <div class="col-12 col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-white">
                            <i class="bi bi-search"></i>
                        </span>

                        <input type="text" name="q" class="form-control"
                            value="{{ $pencarian }}"
                            placeholder="Cari nama atau email pengguna...">
                    </div>
                </div>

                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Cari</button>

                    @if ($pencarian !== '')
                        <a href="{{ route('pengguna.index') }}" class="btn btn-outline-secondary">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="fw-bold mb-1">Daftar Pengguna</h6>
                    <small class="text-muted">
                        Akun yang diblokir karena brute force dapat diaktifkan kembali di sini.
                    </small>
                </div>

                <a href="{{ route('pengguna.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-person-plus me-1"></i> Tambah Pengguna
                </a>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Pengguna</th>
                            <th>Peran</th>
                            <th>Status Akun</th>
                            <th>2FA</th>
                            <th>Gagal Login</th>
                            <th class="text-end pe-3">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($pengguna as $item)
                            @php
                                $aktor = auth()->user();
                                $bolehKelola = $aktor->isSuperAdmin()
                                    || ! $item->hasRole(\App\Enums\NamaPeran::Admin, \App\Enums\NamaPeran::SuperAdmin);
                                $diriSendiri = $aktor->is($item);
                            @endphp

                            <tr>
                                <td class="ps-3">
                                    <div class="fw-semibold">{{ $item->nama_pengguna }}</div>
                                    <div class="text-muted small">{{ $item->email }}</div>
                                </td>

                                <td>
                                    <span class="badge bg-secondary-subtle text-secondary">
                                        {{ ucfirst(str_replace('_', ' ', $item->peran?->nama_peran ?? '-')) }}
                                    </span>
                                </td>

                                <td>
                                    @if ($item->isDiblokir())
                                        <span class="badge bg-danger">Diblokir</span>
                                        <div class="text-muted small">
                                            Sejak {{ $item->diblokir_pada->translatedFormat('d M Y H:i') }}
                                        </div>
                                    @elseif ($item->sedangTerkunci())
                                        <span class="badge bg-warning text-dark">Terkunci</span>
                                        <div class="text-muted small">
                                            Sampai {{ $item->terkunci_sampai->translatedFormat('d M Y H:i') }}
                                        </div>
                                    @elseif (! $item->status_aktif)
                                        <span class="badge bg-secondary">Nonaktif</span>
                                    @else
                                        <span class="badge bg-success">Aktif</span>
                                    @endif
                                </td>

                                <td>
                                    @if ($item->hasTwoFactorEnabled())
                                        <span class="badge bg-primary">Aktif</span>
                                    @else
                                        <span class="badge bg-light text-dark border">Belum</span>
                                    @endif
                                </td>

                                <td>
                                    <span class="fw-semibold">{{ $item->gagal_login }}</span>
                                    <span class="text-muted small">/ {{ (int) config('security.login.max_attempts', 5) }}</span>

                                    @if ($item->jumlah_lockout > 0)
                                        <div class="text-muted small">
                                            {{ $item->jumlah_lockout }}x terkunci
                                        </div>
                                    @endif
                                </td>

                                <td class="text-end pe-3">
                                    @if (! $bolehKelola)
                                        <span class="text-muted small">Tidak dapat dikelola</span>
                                    @else
                                        <div class="d-flex flex-wrap justify-content-end gap-1">
                                            @if ($item->isDiblokir())
                                                <form action="{{ route('pengguna.buka-blokir', $item) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')

                                                    <button type="submit" class="btn btn-sm btn-success">
                                                        <i class="bi bi-unlock me-1"></i> Buka Blokir
                                                    </button>
                                                </form>
                                            @endif

                                            <form action="{{ route('pengguna.status', $item) }}" method="POST">
                                                @csrf
                                                @method('PATCH')

                                                <button type="submit"
                                                    class="btn btn-sm {{ $item->status_aktif ? 'btn-outline-secondary' : 'btn-outline-success' }}"
                                                    @disabled($diriSendiri)
                                                    onclick="return confirm('Ubah status aktif akun ini?')">
                                                    <i class="bi bi-power me-1"></i>
                                                    {{ $item->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>

                                            @if ($aktor->isSuperAdmin() && ! $diriSendiri)
                                                <form action="{{ route('pengguna.peran', $item) }}" method="POST"
                                                    class="d-flex gap-1">
                                                    @csrf
                                                    @method('PATCH')

                                                    <select name="peran" class="form-select form-select-sm"
                                                        style="min-width: 130px;" required>
                                                        @foreach (\App\Enums\NamaPeran::cases() as $peran)
                                                            <option value="{{ $peran->value }}"
                                                                @selected($item->peran?->nama_peran === $peran->value)>
                                                                {{ $peran->label() }}
                                                            </option>
                                                        @endforeach
                                                    </select>

                                                    <button type="submit" class="btn btn-sm btn-outline-dark"
                                                        onclick="return confirm('Ubah role akun ini?')">
                                                        <i class="bi bi-person-gear"></i>
                                                    </button>
                                                </form>
                                            @endif

                                            <form action="{{ route('pengguna.reset-password', $item) }}" method="POST">
                                                @csrf

                                                <button type="submit" class="btn btn-sm btn-outline-primary"
                                                    onclick="return confirm('Reset password akun ini? Password sementara akan ditampilkan sekali.')">
                                                    <i class="bi bi-key me-1"></i> Reset Password
                                                </button>
                                            </form>

                                            @if ($item->hasTwoFactorEnabled())
                                                <form action="{{ route('pengguna.reset-2fa', $item) }}" method="POST">
                                                    @csrf

                                                    <button type="submit" class="btn btn-sm btn-outline-danger"
                                                        onclick="return confirm('Reset 2FA akun ini? Pengguna harus mendaftarkan ulang.')">
                                                        <i class="bi bi-shield-slash me-1"></i> Reset 2FA
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Tidak ada pengguna yang cocok.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($pengguna->hasPages())
            <div class="card-footer bg-white">
                {{ $pengguna->links() }}
            </div>
        @endif
    </div>

@endsection
