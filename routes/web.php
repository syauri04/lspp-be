<?php

use App\Http\Controllers\CMS\AboutPageController;
use App\Http\Controllers\CMS\AsesiController;
use App\Http\Controllers\CMS\AsesmenController;
use App\Http\Controllers\CMS\AsesorController;
use App\Http\Controllers\CMS\BukaMukController;
use App\Http\Controllers\CMS\CalendarController;
use App\Http\Controllers\CMS\CategorySkemaSertifikasiController;
use App\Http\Controllers\CMS\DivisionController;
use App\Http\Controllers\CMS\ElemenKompetensiController;
use App\Http\Controllers\CMS\FaqController;
use App\Http\Controllers\CMS\GalleryAlbumController;
use App\Http\Controllers\CMS\HeroBannerController;
use App\Http\Controllers\CMS\KontakWebsiteController;
use App\Http\Controllers\CMS\MapaTemplateController;
use App\Http\Controllers\CMS\MemberController;
use App\Http\Controllers\CMS\MitraController;
use App\Http\Controllers\CMS\NewsArticleController;
use App\Http\Controllers\CMS\NewsCategoryController;
use App\Http\Controllers\CMS\NotifikasiController;
use App\Http\Controllers\CMS\PendaftaranSertifikasiController;
use App\Http\Controllers\CMS\PenerbitanSertifikatController;
use App\Http\Controllers\CMS\PengaturanPembayaranController;
use App\Http\Controllers\CMS\PenggunaCmsController;
use App\Http\Controllers\CMS\PenjadwalanAsesmenController;
use App\Http\Controllers\CMS\ReviewApl01Controller;
use App\Http\Controllers\CMS\SkemaSertifikasiController;
use App\Http\Controllers\CMS\TinyMceController;
use App\Http\Controllers\CMS\TUKController;
use App\Http\Controllers\CMS\VerifikasiPembayaranController;
use App\Http\Controllers\CMS\VoucherController;
use App\Http\Controllers\DokumenPendaftaranController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

/*
| CMS. Lapis akses:
| - 'cms'              : hanya pengguna ber-peran admin / super-admin (lainnya dikeluarkan dari sesi);
| - 'role:super-admin' : operasional sertifikasi & manajemen pengguna;
| - sisanya (dashboard, notifikasi, Content Website): admin & super-admin.
*/
Route::middleware(['auth', 'cms'])->group(function () {

    // ===================== Khusus super admin: operasional sertifikasi =====================
    Route::middleware('role:super-admin')->group(function () {

        // Penjadwalan Asesmen
        Route::prefix('penjadwalan-asesmen')->name('penjadwalan-asesmen.')->group(function () {
            Route::get('/', [PenjadwalanAsesmenController::class, 'index'])->name('index');
            Route::get('/{kodePendaftaran}/create', [PenjadwalanAsesmenController::class, 'create'])->name('create');
            Route::post('/{kodePendaftaran}', [PenjadwalanAsesmenController::class, 'store'])->name('store');
        });

        // Review FR.APL.01 (admin LSP)
        Route::prefix('review-apl01')->name('review-apl01.')->group(function () {
            Route::get('/', [ReviewApl01Controller::class, 'index'])->name('index');
            Route::get('/{dokumen}', [ReviewApl01Controller::class, 'show'])->whereNumber('dokumen')->name('show');
            Route::post('/{dokumen}', [ReviewApl01Controller::class, 'update'])->whereNumber('dokumen')->name('update');
            Route::get('/{dokumen}/bukti/{bukti}', [ReviewApl01Controller::class, 'bukti'])->whereNumber(['dokumen', 'bukti'])->name('bukti');
            Route::get('/{dokumen}/relevan/{relevan}', [ReviewApl01Controller::class, 'relevan'])->whereNumber(['dokumen', 'relevan'])->name('relevan');
            Route::get('/{dokumen}/tanda-tangan/{pihak}', [ReviewApl01Controller::class, 'tandaTangan'])->whereNumber('dokumen')->name('tanda-tangan');
        });

        // Verifikasi bukti transfer manual
        Route::prefix('verifikasi-pembayaran')->name('verifikasi-pembayaran.')->group(function () {
            Route::get('/', [VerifikasiPembayaranController::class, 'index'])->name('index');
            Route::get('/{bukti}', [VerifikasiPembayaranController::class, 'show'])->whereNumber('bukti')->name('show');
            Route::post('/{bukti}/setujui', [VerifikasiPembayaranController::class, 'setujui'])->whereNumber('bukti')->name('setujui');
            Route::post('/{bukti}/tolak', [VerifikasiPembayaranController::class, 'tolak'])->whereNumber('bukti')->name('tolak');
            Route::get('/{bukti}/berkas', [VerifikasiPembayaranController::class, 'berkas'])->whereNumber('bukti')->name('berkas');
        });

        // Pengaturan pembayaran: metode (DOKU / transfer manual) & rekening LSP
        Route::prefix('pengaturan-pembayaran')->name('pengaturan-pembayaran.')->group(function () {
            Route::get('/', [PengaturanPembayaranController::class, 'index'])->name('index');
            Route::put('/metode', [PengaturanPembayaranController::class, 'simpanMetode'])->name('metode');
            Route::get('/rekening/create', [PengaturanPembayaranController::class, 'create'])->name('rekening.create');
            Route::post('/rekening', [PengaturanPembayaranController::class, 'store'])->name('rekening.store');
            Route::get('/rekening/{rekening}/edit', [PengaturanPembayaranController::class, 'edit'])->whereNumber('rekening')->name('rekening.edit');
            Route::put('/rekening/{rekening}', [PengaturanPembayaranController::class, 'update'])->whereNumber('rekening')->name('rekening.update');
            Route::delete('/rekening/{rekening}', [PengaturanPembayaranController::class, 'destroy'])->whereNumber('rekening')->name('rekening.destroy');
        });

        // Voucher potongan biaya sertifikasi (dipakai asesi di checkout)
        Route::resource('vouchers', VoucherController::class);

        // Super admin membuka penilaian di MUK (baca & cetak dokumen).
        Route::post('muk/{penilaian}/buka', BukaMukController::class)->whereNumber('penilaian')
            ->middleware('throttle:20,1,cms-buka-muk')->name('muk.buka');

        // Penerbitan sertifikat (SK & e-sertifikat) setelah asesmen MUK selesai.
        // Lihat: semua user CMS. Ubah: super admin (Gate kelola-sertifikasi, dicek di controller).
        Route::prefix('penerbitan-sertifikat')->name('penerbitan-sertifikat.')->whereNumber('penerbitan')->group(function () {
            Route::get('/', [PenerbitanSertifikatController::class, 'index'])->name('index');
            Route::get('/{penerbitan}', [PenerbitanSertifikatController::class, 'show'])->name('show');
            Route::post('/{penerbitan}/dokumen/{jenis}', [PenerbitanSertifikatController::class, 'unggahDokumen'])
                ->where('jenis', '[a-z_]+')->middleware('throttle:30,1,cms-sertifikasi-unggah')->name('dokumen.unggah');
            Route::get('/{penerbitan}/dokumen/{jenis}', [PenerbitanSertifikatController::class, 'berkasDokumen'])
                ->where('jenis', '[a-z_]+')->name('dokumen.berkas');
            Route::post('/{penerbitan}/sertifikat', [PenerbitanSertifikatController::class, 'simpanSertifikat'])
                ->middleware('throttle:30,1,cms-sertifikasi-unggah')->name('sertifikat.simpan');
            Route::get('/{penerbitan}/sertifikat', [PenerbitanSertifikatController::class, 'berkasSertifikat'])->name('sertifikat.berkas');
            Route::post('/{penerbitan}/sertifikat/status', [PenerbitanSertifikatController::class, 'ubahStatusSertifikat'])->name('sertifikat.status');
            Route::post('/{penerbitan}/selesaikan', [PenerbitanSertifikatController::class, 'selesaikan'])->name('selesaikan');
        });

        // Asesmen
        Route::prefix('asesmen')->name('asesmen.')->group(function () {
            Route::get('/', [AsesmenController::class, 'index'])->name('index');
            Route::get('/{jadwalAsesmen}', [AsesmenController::class, 'show'])->name('show');
        });

        // Pendaftaran Sertifikasi
        Route::prefix('pendaftaran')
            ->name('pendaftaran.')
            ->group(function () {
                Route::get('/', [PendaftaranSertifikasiController::class, 'index'])
                    ->name('index');

                Route::get('/{pendaftaran:kode_pendaftaran}', [PendaftaranSertifikasiController::class, 'show'])
                    ->name('show');

                Route::post('/{pendaftaran:kode_pendaftaran}/approve', [PendaftaranSertifikasiController::class, 'approve'])
                    ->name('approve');

                Route::post('/{pendaftaran:kode_pendaftaran}/reject', [PendaftaranSertifikasiController::class, 'reject'])
                    ->name('reject');

                Route::post('/{pendaftaran:kode_pendaftaran}/reset-sesi-pembayaran', [PendaftaranSertifikasiController::class, 'resetSesiPembayaran'])
                    ->name('reset-sesi-pembayaran');
            });

        // view Dokumen
        Route::get('/dokumen/{dokumen}/preview', [DokumenPendaftaranController::class, 'preview'])
            ->middleware('signed')
            ->name('dokumen.preview');

        // Asesi
        Route::patch('asesis/{asesi}/nonaktifkan', [AsesiController::class, 'nonaktifkan'])->name('asesis.nonaktifkan');
        Route::patch('asesis/{asesi}/aktifkan', [AsesiController::class, 'aktifkan'])->name('asesis.aktifkan');
        Route::resource('asesis', AsesiController::class);
        // Asesor
        Route::resource('asesors', AsesorController::class);

        // Manajemen pengguna CMS (super admin & admin)
        Route::resource('pengguna-cms', PenggunaCmsController::class)->except('show')
            ->parameters(['pengguna-cms' => 'pengguna']);
    });
    // =================== Akhir khusus super admin ===================

    // Notifikasi lonceng CMS (milik admin yang login)
    Route::prefix('notifikasi-admin')->name('notifikasi-admin.')->group(function () {
        Route::get('/', [NotifikasiController::class, 'index'])->name('index');
        Route::post('/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('baca-semua');
        Route::get('/{id}', [NotifikasiController::class, 'buka'])->whereUuid('id')->name('buka');
    });

    Route::post('/tinymce/upload', [TinyMceController::class, 'upload'])
        ->name('tinymce.upload');

    Route::get('/dashboard', function () {
        return view('layouts.dashboard');
    })->name('dashboard');

    // Hero Banner
    Route::resource(
        'hero-banner',
        HeroBannerController::class
    );

    // About Page
    Route::get(
        '/about-page',
        [AboutPageController::class, 'edit']
    )->name('about-page.edit');

    Route::post(
        '/about-page',
        [AboutPageController::class, 'update']
    )->name('about-page.update');

    // Kontak website (footer "Kontak Kami" & tombol WhatsApp mengambang)
    Route::get('/kontak-website', [KontakWebsiteController::class, 'edit'])->name('kontak-website.edit');
    Route::put('/kontak-website', [KontakWebsiteController::class, 'update'])->name('kontak-website.update');

    // Sturktur Organisasi
    Route::resource('organizational/divisions', DivisionController::class);

    Route::resource('organizational/members', MemberController::class);

    // TUK
    Route::resource('tuks', TUKController::class);

    // Berita
    Route::resource(
        'news/news-categories',
        NewsCategoryController::class
    );

    Route::resource(
        'news/news-articles',
        NewsArticleController::class
    );

    // Galeri
    Route::resource(
        'gallery-albums',
        GalleryAlbumController::class
    );

    // Route tambahan untuk manajemen foto per item
    Route::delete(
        'gallery-photos/{galleryPhoto}',
        [GalleryAlbumController::class, 'destroyPhoto']
    )->name('gallery-photos.destroy');

    Route::patch(
        'gallery-photos/{galleryPhoto}/toggle',
        [GalleryAlbumController::class, 'togglePhoto']
    )->name('gallery-photos.toggle');

    Route::post(
        'gallery-photos/reorder',
        [GalleryAlbumController::class, 'reorderPhotos']
    )->name('gallery-photos.reorder');

    // Sturktur Organisasi
    Route::resource('sertifikat/skema-categories', CategorySkemaSertifikasiController::class);

    Route::resource('sertifikat/skema-sertifikasi', SkemaSertifikasiController::class);

    Route::prefix('sertifikat/skema-sertifikasi/{skema_sertifikasi}/unit-kompetensi/{unit_kompetensi}')
        ->name('skema-sertifikasi.unit-kompetensi.')
        ->group(function () {
            Route::get('elemen', [ElemenKompetensiController::class, 'edit'])->name('elemen.edit');
            Route::put('elemen', [ElemenKompetensiController::class, 'update'])->name('elemen.update');
        });

    // Template FR.MAPA.01/02 per skema + metode (kt/tpd/vp)
    Route::get('sertifikat/skema-sertifikasi/{skema_sertifikasi}/mapa/{metode}', [MapaTemplateController::class, 'edit'])
        ->whereIn('metode', ['kt', 'tpd', 'vp', 'umum'])->name('skema-sertifikasi.mapa.edit');
    Route::put('sertifikat/skema-sertifikasi/{skema_sertifikasi}/mapa/{metode}', [MapaTemplateController::class, 'update'])
        ->whereIn('metode', ['kt', 'tpd', 'vp', 'umum'])->name('skema-sertifikasi.mapa.update');
    Route::get('mapa-template/ttd/{penandatangan}', [MapaTemplateController::class, 'ttd'])
        ->whereNumber('penandatangan')->name('mapa-template.ttd');

    // Calendar
    Route::resource('calendars', CalendarController::class);
    // Faqs
    Route::resource('faqs', FaqController::class);

    // Mitra
    Route::resource(
        'mitras',
        MitraController::class
    );
});

require __DIR__.'/auth.php';
