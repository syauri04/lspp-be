<!-- ========== Left Sidebar Start ========== -->
<div class="vertical-menu">
    <div data-simplebar class="h-100">
        <div class="user-sidebar text-center">
            <div class="dropdown">
                <div class="user-img">
                    <img src="{{ asset('statis/images/users/user.png') }}" alt="" class="rounded-circle" />
                    <span class="avatar-online bg-success"></span>
                </div>
                <div class="user-info">
                    <h5 class="mt-3 font-size-16 text-white">{{ auth()->user()?->name ?? 'LSPP 306' }}</h5>
                    <span class="font-size-13 text-white-50">{{ \App\Models\User::PERAN_CMS[auth()->user()?->peranCms()] ?? '' }}</span>
                </div>
            </div>
        </div>

        <!--- Sidemenu -->
        <div id="sidebar-menu">
            <!-- Left Menu Start -->
            <ul class="metismenu list-unstyled" id="side-menu">
                <li class="menu-title">Beranda</li>

                <li>
                    <a href="{{ url('/dashboard') }}" class="waves-effect">
                        <i class="dripicons-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                {{-- Operasional sertifikasi & pengguna: khusus super admin (route juga dijaga role:super-admin). --}}
                @role(\App\Models\User::SUPER_ADMIN)
                <li class="menu-title">Management Sertifikasi</li>
                <li>
                    <a href="{{ route('pendaftaran.index') }}" class="waves-effect">
                        <i class="dripicons-checklist"></i>
                        @if ($hitungMenu['pendaftaran'] ?? 0)
                            <span class="badge rounded-pill bg-danger float-end" title="Pendaftaran perlu direview">{{ $hitungMenu['pendaftaran'] > 99 ? '99+' : $hitungMenu['pendaftaran'] }}</span>
                        @endif
                        <span>Pendaftaran Sertifikasi</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('verifikasi-pembayaran.index') }}" class="waves-effect">
                        <i class="dripicons-wallet"></i>
                        @if ($hitungMenu['verifikasi_pembayaran'] ?? 0)
                            <span class="badge rounded-pill bg-warning text-dark float-end" title="Bukti transfer menunggu verifikasi">{{ $hitungMenu['verifikasi_pembayaran'] > 99 ? '99+' : $hitungMenu['verifikasi_pembayaran'] }}</span>
                        @endif
                        <span>Verifikasi Pembayaran</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('penjadwalan-asesmen.index') }}" class="waves-effect">
                        <i class="dripicons-calendar"></i>
                        @if ($hitungMenu['penjadwalan'] ?? 0)
                            <span class="badge rounded-pill bg-info float-end" title="Sudah lunas, belum dijadwalkan">{{ $hitungMenu['penjadwalan'] > 99 ? '99+' : $hitungMenu['penjadwalan'] }}</span>
                        @endif
                        <span>Penjadwalan Asesmen</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('asesmen.index') }}" class="waves-effect">
                        <i class="dripicons-view-list-large"></i>
                        <span>Daftar Asesmen</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('review-apl01.index') }}" class="waves-effect">
                        <i class="dripicons-document-edit"></i>
                        @if ($hitungMenu['review_apl01'] ?? 0)
                            <span class="badge rounded-pill bg-danger float-end" title="FR.APL.01 menunggu review">{{ $hitungMenu['review_apl01'] > 99 ? '99+' : $hitungMenu['review_apl01'] }}</span>
                        @endif
                        <span>Review FR.APL.01</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('penerbitan-sertifikat.index') }}" class="waves-effect">
                        <i class="dripicons-trophy"></i>
                        @if ($hitungMenu['penerbitan_sertifikat'] ?? 0)
                            <span class="badge rounded-pill bg-success float-end" title="Sertifikat perlu diproses">{{ $hitungMenu['penerbitan_sertifikat'] > 99 ? '99+' : $hitungMenu['penerbitan_sertifikat'] }}</span>
                        @endif
                        <span>Penerbitan Sertifikat</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('vouchers.index') }}" class="waves-effect">
                        <i class="dripicons-ticket"></i>
                        <span>Voucher</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('pengaturan-pembayaran.index') }}" class="waves-effect">
                        <i class="dripicons-gear"></i>
                        <span>Pengaturan Pembayaran</span>
                    </a>
                </li>

                <li class="menu-title">Users</li>
                <li>
                    <a href="{{ route('asesis.index') }}" class="waves-effect">
                        <i class="dripicons-checklist"></i>
                        <span>Daftar Asesi</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('asesors.index') }}" class="waves-effect">
                        <i class="dripicons-checklist"></i>
                        <span>Daftar Asesor</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('pengguna-cms.index') }}" class="waves-effect {{ request()->is('pengguna-cms*') ? 'mm-active' : '' }}">
                        <i class="dripicons-user-group"></i>
                        <span>Pengguna CMS</span>
                    </a>
                </li>
                @endrole

                <li class="menu-title">Content Website</li>
                <li>
                    <a href="{{ route('hero-banner.index') }}" class="waves-effect">
                        <i class="dripicons-device-desktop"></i>
                        <span>Hero Banner</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('about-page.edit') }}" class="waves-effect">
                        <i class="dripicons-document"></i>
                        <span>Tentang Kami</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('kontak-website.edit') }}" class="waves-effect">
                        <i class="dripicons-phone"></i>
                        <span>Kontak Kami</span>
                    </a>
                </li>

                <li>
                    <a href="javascript: void(0);"
                        class="has-arrow waves-effect  {{ request()->segment(1) === 'sertifikat' ? 'mm-active' : '' }}">
                        <i class="dripicons-card"></i>
                        <span>Skema Sertifikasi</span>
                    </a>
                    <ul class="sub-menu {{ request()->segment(1) === 'sertifikat' ? 'mm-collapse mm-show' : '' }}">
                        <li class="{{ request()->segment(2) === 'skema-categories' ? 'mm-active' : '' }}"><a
                                href="{{ route('skema-categories.index') }}">Kategori Skema</a></li>
                        <li class="{{ request()->segment(2) === 'skema-sertifikasi' ? 'mm-active' : '' }}"><a
                                href="{{ route('skema-sertifikasi.index') }}">Skema Sertifikasi</a></li>
                    </ul>
                </li>

                <li>
                    <a href="javascript: void(0);"
                        class="has-arrow waves-effect  {{ request()->segment(1) === 'organizational' ? 'mm-active' : '' }}">
                        <i class="dripicons-network-3"></i>
                        <span>Struktur Organisasi</span>
                    </a>
                    <ul class="sub-menu {{ request()->segment(1) === 'organizational' ? 'mm-collapse mm-show' : '' }}">
                        <li class="{{ request()->segment(2) === 'divisions' ? 'mm-active' : '' }}"><a
                                href="{{ route('divisions.index') }}">Divisi</a></li>
                        <li class="{{ request()->segment(2) === 'members' ? 'mm-active' : '' }}"><a
                                href="{{ route('members.index') }}">Anggota</a></li>
                    </ul>
                </li>

                <li>
                    <a href="{{ route('tuks.index') }}" class="waves-effect">
                        <i class="dripicons-map"></i>
                        <span>Lokasi TUK</span>
                    </a>
                </li>

                <li>
                    <a href="javascript: void(0);"
                        class="has-arrow waves-effect  {{ request()->segment(1) === 'news' ? 'mm-active' : '' }}">
                        <i class=" dripicons-article"></i>
                        <span>Berita</span>
                    </a>
                    <ul class="sub-menu {{ request()->segment(1) === 'news' ? 'mm-collapse mm-show' : '' }}">
                        <li class="{{ request()->segment(2) === 'categories' ? 'mm-active' : '' }}"><a
                                href="{{ route('news-categories.index') }}">Kategori</a></li>
                        <li class="{{ request()->segment(2) === 'articles' ? 'mm-active' : '' }}"><a
                                href="{{ route('news-articles.index') }}">Artikel</a></li>
                    </ul>
                </li>



                <li>
                    <a href="{{ route('gallery-albums.index') }}" class="waves-effect">
                        <i class="dripicons-photo-group"></i>
                        <span>Galeri Albums</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('calendars.index') }}" class="waves-effect">
                        <i class="dripicons-calendar"></i>
                        <span>Kalender</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('faqs.index') }}" class="waves-effect">
                        <i class="dripicons-checklist"></i>
                        <span>FAQ</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('mitras.index') }}" class="waves-effect">
                        <i class="dripicons-feed"></i>
                        <span>Mitra</span>
                    </a>
                </li>




            </ul>
        </div>
        <!-- Sidebar -->
    </div>
</div>
<!-- Left Sidebar End -->
