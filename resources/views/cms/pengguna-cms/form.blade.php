@extends('layouts.app')

@php $baru = ! $pengguna->exists; @endphp

@section('title', $baru ? 'Tambah Pengguna CMS' : 'Ubah Pengguna CMS')

@section('content')
    <div class="page-content">

        @include('layouts.partials.pagetitle', [
            'pagetitle' => 'Users',
            'subtitle' => 'Pengguna CMS',
            'title' => $baru ? 'Tambah' : 'Ubah',
            'action' => null,
        ])

        <div class="container-fluid">
            <div class="page-content-wrapper">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row">
                    <div class="col-lg-7">
                        <div class="card">
                            <div class="card-body">
                                <form action="{{ $baru ? route('pengguna-cms.store') : route('pengguna-cms.update', $pengguna) }}" method="POST" autocomplete="off">
                                    @csrf
                                    @unless ($baru)
                                        @method('PUT')
                                    @endunless

                                    <div class="mb-3">
                                        <label for="name" class="form-label">Nama <span class="text-danger">*</span></label>
                                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" maxlength="100" required
                                            value="{{ old('name', $pengguna->name) }}">
                                        <small class="text-muted">Nama ini tampil di dokumen yang ditandatangani (mis. review FR.APL.01).</small>
                                    </div>

                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                        <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" maxlength="255" required
                                            autocomplete="off" value="{{ old('email', $pengguna->email) }}">
                                        <small class="text-muted">Dipakai untuk login CMS.</small>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label d-block">Peran <span class="text-danger">*</span></label>
                                        @php $diriSendiri = ! $baru && $pengguna->is(auth()->user()); @endphp
                                        @foreach (\App\Models\User::PERAN_CMS as $nilai => $label)
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="peran" id="peran-{{ $nilai }}" value="{{ $nilai }}"
                                                    @checked(old('peran', $peranSaatIni) === $nilai)
                                                    @disabled($diriSendiri && $peranSaatIni !== $nilai)>
                                                <label class="form-check-label" for="peran-{{ $nilai }}">
                                                    <strong>{{ $label }}</strong> —
                                                    {{ $nilai === \App\Models\User::SUPER_ADMIN ? 'seluruh menu CMS, termasuk pengelolaan pengguna.' : 'hanya menu Content Website.' }}
                                                </label>
                                            </div>
                                        @endforeach
                                        @if ($diriSendiri)
                                            <small class="text-muted">Peran akun Anda sendiri tidak dapat diubah.</small>
                                        @endif
                                    </div>

                                    <hr>
                                    <p class="text-muted small mb-2">
                                        {{ $baru ? 'Password awal pengguna.' : 'Isi hanya bila ingin mengganti password. Sesi pengguna tsb di perangkat lain akan dikeluarkan.' }}
                                        Minimal 8 karakter, huruf besar & kecil, angka, dan simbol.
                                    </p>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="password" class="form-label">Password @if ($baru)<span class="text-danger">*</span>@endif</label>
                                            <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror"
                                                maxlength="255" autocomplete="new-password" @required($baru)>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="password_confirmation" class="form-label">Konfirmasi Password @if ($baru)<span class="text-danger">*</span>@endif</label>
                                            <input type="password" name="password_confirmation" id="password_confirmation" class="form-control"
                                                maxlength="255" autocomplete="new-password" @required($baru)>
                                        </div>
                                    </div>

                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-primary">Simpan</button>
                                        <a href="{{ route('pengguna-cms.index') }}" class="btn btn-light">Batal</a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
