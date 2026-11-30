@extends('layouts.app')

@section('title', 'Pengguna CMS')

@section('content')
    <div class="page-content">

        @include('layouts.partials.pagetitle', [
            'pagetitle' => 'Users',
            'subtitle' => 'Pengguna CMS',
            'title' => 'List',
            'action' => [
                'label' => 'Tambah Pengguna',
                'url' => route('pengguna-cms.create'),
                'icon' => 'mdi mdi-plus-circle',
                'type' => 'success',
            ],
        ])

        <div class="container-fluid">
            <div class="page-content-wrapper">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="mdi mdi-check-circle-outline me-1"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="mdi mdi-alert-circle-outline me-1"></i> {{ $errors->first() }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <div class="card">
                    <div class="card-body">
                        <p class="text-muted mb-3">
                            <strong>Super Admin</strong>: seluruh menu CMS. <strong>Admin</strong>: hanya menu Content Website.
                            Minimal harus ada 1 super admin.
                        </p>

                        <form method="GET" class="row g-2 mb-3">
                            <div class="col-md-5">
                                <input type="search" name="cari" class="form-control" maxlength="100" placeholder="Cari nama / email..."
                                    value="{{ request('cari') }}">
                            </div>
                            <div class="col-md-3">
                                <select name="peran" class="form-select">
                                    <option value="">Semua peran</option>
                                    @foreach (\App\Models\User::PERAN_CMS as $nilai => $label)
                                        <option value="{{ $nilai }}" @selected(request('peran') === $nilai)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-primary w-100">Filter</button>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" style="width:60px;">No</th>
                                        <th>Nama</th>
                                        <th>Email</th>
                                        <th style="width:140px;">Peran</th>
                                        <th style="width:150px;">Dibuat</th>
                                        <th class="text-center" style="width:150px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($pengguna as $i => $u)
                                        @php
                                            $peran = $u->roles->pluck('name')->contains(\App\Models\User::SUPER_ADMIN)
                                                ? \App\Models\User::SUPER_ADMIN
                                                : \App\Models\User::ADMIN;
                                            $diriSendiri = $u->is(auth()->user());
                                            $superAdminTerakhir = $peran === \App\Models\User::SUPER_ADMIN && $jumlahSuperAdmin <= 1;
                                            $alasanTakBisaHapus = $diriSendiri
                                                ? 'Tidak dapat menghapus akun sendiri'
                                                : ($superAdminTerakhir ? 'Super admin terakhir tidak dapat dihapus' : null);
                                        @endphp
                                        <tr>
                                            <td class="text-center">{{ $pengguna->firstItem() + $i }}</td>
                                            <td>
                                                {{ $u->name }}
                                                @if ($diriSendiri)
                                                    <span class="badge bg-light text-dark ms-1">Anda</span>
                                                @endif
                                            </td>
                                            <td>{{ $u->email }}</td>
                                            <td>
                                                <span class="badge {{ $peran === \App\Models\User::SUPER_ADMIN ? 'bg-danger' : 'bg-info' }}">
                                                    {{ \App\Models\User::PERAN_CMS[$peran] }}
                                                </span>
                                            </td>
                                            <td class="small">{{ $u->created_at?->format('d M Y') }}</td>
                                            <td class="text-center">
                                                <a href="{{ route('pengguna-cms.edit', $u) }}" class="btn btn-sm btn-outline-primary" title="Ubah">
                                                    <i class="mdi mdi-pencil"></i>
                                                </a>
                                                @if ($alasanTakBisaHapus)
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="{{ $alasanTakBisaHapus }}">
                                                        <i class="mdi mdi-delete"></i>
                                                    </button>
                                                @else
                                                    <form action="{{ route('pengguna-cms.destroy', $u) }}" method="POST" class="d-inline"
                                                        onsubmit="return confirm('Hapus pengguna {{ e($u->name) }}? Akun tidak dapat login lagi; namanya tetap tercatat di riwayat.')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                            <i class="mdi mdi-delete"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">Tidak ada pengguna.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">{{ $pengguna->links() }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
