<?php

use App\Models\AboutPage;
use App\Models\Asesor;
use App\Models\PenerbitanSertifikasi;
use App\Models\PenilaianMuk;
use App\Models\Sertifikat;
use App\Models\User;
use App\Services\Muk\SinkronStatusAsesmen;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\Support\MukFixture;

/** E-sertifikat dengan status penerbitan & sertifikat tertentu. */
function tkSertifikat(string $nama, string $aktif, string $penerbitan = PenerbitanSertifikasi::SELESAI, string $status = Sertifikat::BERLAKU): Sertifikat
{
    static $n = 0;
    $n++;
    $p = MukFixture::penilaian();
    $p->update(['status' => PenilaianMuk::STATUS_SELESAI_KOMPETEN, 'selesai_at' => now()]);
    DB::transaction(fn () => app(SinkronStatusAsesmen::class)->selesai($p->fresh()));
    $pn = PenerbitanSertifikasi::where('pendaftaran_sertifikasi_id', $p->pendaftaran_sertifikasi_id)->firstOrFail();
    $pn->update(['status' => $penerbitan]);

    return $pn->sertifikat()->create([
        'nama_pemegang' => $nama, 'skema_judul' => ['id' => 'Skema Uji', 'en' => 'Test Scheme'], 'skema_nomor' => 'S-1',
        'unit_kompetensi' => [], 'no_blanko' => "BL{$n}", 'no_blanko_normal' => "BL{$n}",
        'no_sertifikat' => "NS{$n}", 'no_sertifikat_normal' => "NS{$n}",
        'tanggal_aktif' => $aktif, 'tanggal_expired' => now()->parse($aktif)->addYears(3)->toDateString(),
        'status' => $status, 'path_file' => 'x.pdf', 'nama_file_asli' => 'x.pdf', 'ukuran_file' => 1,
    ]);
}

describe('direktori asesor', function () {
    it('hanya asesor aktif, tanpa email/telepon, dapat dicari & dipaginasi', function () {
        Asesor::factory()->create(['nama' => 'Budi Asesor', 'nomor_registrasi' => 'MET.001', 'status' => 'aktif', 'photo' => 'uploads/asesor/b.jpg']);
        Asesor::factory()->create(['nama' => 'Ani Asesor', 'nomor_registrasi' => 'MET.002', 'status' => 'aktif']);
        Asesor::factory()->create(['nama' => 'Nonaktif Asesor', 'nomor_registrasi' => 'MET.003', 'status' => 'nonaktif']);

        $this->getJson('/api/direktori/asesor')
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=300, public')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0', ['nama' => 'Ani Asesor', 'nomor_registrasi' => 'MET.002', 'foto' => null])
            ->assertJsonPath('data.1.foto', asset('uploads/asesor/b.jpg'));

        $this->getJson('/api/direktori/asesor?search=met.001')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.nama', 'Budi Asesor');
        $this->getJson('/api/direktori/asesor?search=%25')->assertJsonPath('meta.total', 0); // wildcard tidak bocor
        $this->getJson('/api/direktori/asesor?per_page=1&page=2')->assertJsonPath('data.0.nama', 'Budi Asesor')->assertJsonPath('meta.last_page', 2);
        $this->getJson('/api/direktori/asesor?per_page=51')->assertUnprocessable();
        $this->getJson('/api/direktori/asesor?search='.str_repeat('a', 101))->assertUnprocessable();
    });
});

describe('direktori pemegang sertifikat', function () {
    it('hanya penerbitan selesai & tidak dicabut, tanpa no. blanko, terbaru dulu, dipaginasi', function () {
        tkSertifikat('Lama', '2026-01-10');
        tkSertifikat('Baru', '2026-11-01');
        tkSertifikat('Belum Selesai', '2026-11-02', PenerbitanSertifikasi::SIAP_DISELESAIKAN);
        tkSertifikat('Dicabut', '2026-11-03', status: Sertifikat::TIDAK_BERLAKU);

        $res = $this->getJson('/api/direktori/pemegang-sertifikat')->assertOk()->assertJsonPath('meta.total', 2);
        expect(collect($res->json('data'))->pluck('nama')->all())->toBe(['Baru', 'Lama'])
            ->and(array_keys($res->json('data.0')))->toBe(['nama', 'no_sertifikat', 'skema', 'tanggal_aktif', 'tanggal_expired', 'berlaku'])
            ->and($res->json('data.0.skema'))->toEqual(['id' => 'Skema Uji', 'en' => 'Test Scheme']);

        $this->getJson('/api/direktori/pemegang-sertifikat?per_page=1&page=2')->assertJsonPath('data.0.nama', 'Lama');
        $this->getJson('/api/direktori/pemegang-sertifikat?per_page=21')->assertUnprocessable();
    });
});

describe('struktur organisasi (CMS Tentang Kami)', function () {
    beforeEach(function () {
        $this->admin = User::factory()->create();
        $this->isian = ['title_id' => 'Tentang', 'title_en' => 'About'];
    });

    afterEach(function () {
        foreach (File::glob(public_path('uploads/about/struktur-organisasi-*')) as $f) {
            File::delete($f);
        }
    });

    it('unggah gambar -> tersimpan dengan nama acak & tampil di API; ganti -> berkas lama dihapus', function () {
        $this->actingAs($this->admin)->post(route('about-page.update'), [
            ...$this->isian, 'struktur_organisasi' => UploadedFile::fake()->image('../../bagan.png', 1200, 800),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $lama = AboutPage::first()->struktur_organisasi;
        expect($lama)->toStartWith('uploads/about/struktur-organisasi-')->toEndWith('.png')->not->toContain('bagan')
            ->and(File::exists(public_path($lama)))->toBeTrue();
        $this->actingAs($this->admin)->getJson('/api/about/detail')->assertJsonPath('data.struktur_organisasi', asset($lama));

        $this->actingAs($this->admin)->post(route('about-page.update'), [
            ...$this->isian, 'struktur_organisasi' => UploadedFile::fake()->image('baru.webp'),
        ])->assertSessionHasNoErrors();
        $baru = AboutPage::first()->struktur_organisasi;
        expect($baru)->not->toBe($lama)->and(File::exists(public_path($lama)))->toBeFalse()->and(File::exists(public_path($baru)))->toBeTrue();

        // Simpan tanpa berkas -> gambar tetap.
        $this->actingAs($this->admin)->post(route('about-page.update'), $this->isian)->assertSessionHasNoErrors();
        expect(AboutPage::first()->struktur_organisasi)->toBe($baru);
    });

    it('menolak SVG, bukan gambar, dan berkas > 5 MB', function () {
        foreach ([
            UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->image('besar.png')->size(5121),
        ] as $berkas) {
            $this->actingAs($this->admin)->post(route('about-page.update'), [...$this->isian, 'struktur_organisasi' => $berkas])
                ->assertSessionHasErrors('struktur_organisasi');
        }
        expect(AboutPage::first()?->struktur_organisasi)->toBeNull();
    });
});
