<?php

use App\Models\DokumenPenilaian;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (array_keys(User::PERAN_CMS) as $peran) {
        Role::firstOrCreate(['name' => $peran, 'guard_name' => 'web']);
    }
});

function pcmsUser(?string $peran, array $atribut = []): User
{
    $u = User::factory()->create($atribut);
    if ($peran) {
        $u->assignRole($peran);
    }

    return $u;
}

const PCMS_PW = 'Rahasia#2026';

describe('akses CMS per peran', function () {
    it('admin hanya Content Website; super admin semua; tanpa peran dikeluarkan', function () {
        $admin = pcmsUser(User::ADMIN);
        $super = pcmsUser(User::SUPER_ADMIN);

        foreach (['dashboard', 'hero-banner.index', 'about-page.edit', 'kontak-website.edit', 'tuks.index', 'faqs.index', 'news-articles.index'] as $r) {
            $this->actingAs($admin)->get(route($r))->assertOk();
        }
        foreach (['pendaftaran.index', 'review-apl01.index', 'asesors.index', 'asesis.index', 'pengguna-cms.index', 'penerbitan-sertifikat.index', 'vouchers.index'] as $r) {
            $this->actingAs($admin)->get(route($r))->assertForbidden();
            $this->actingAs($super)->get(route($r))->assertOk();
        }

        // Menu operasional tidak tampil untuk admin.
        $this->actingAs($admin)->get(route('dashboard'))->assertDontSee('Pengguna CMS')->assertDontSee('Review FR.APL.01')->assertSee('Hero Banner');
        $this->actingAs($super)->get(route('dashboard'))->assertSee('Pengguna CMS');

        // Tanpa peran (mis. akun token API website / pendaftar lama) -> dikeluarkan.
        $tanpa = pcmsUser(null);
        $this->actingAs($tanpa)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    });
});

describe('manajemen pengguna CMS', function () {
    it('super admin menambah pengguna; daftar hanya pengguna CMS; password kuat wajib', function () {
        $super = pcmsUser(User::SUPER_ADMIN, ['name' => 'Kepala LSP']);
        pcmsUser(null, ['name' => 'Public API']);

        $this->actingAs($super)->post(route('pengguna-cms.store'), [
            'name' => 'Admin Konten', 'email' => 'Konten@LSPP306.com', 'password' => 'lemah', 'password_confirmation' => 'lemah', 'peran' => User::ADMIN,
        ])->assertSessionHasErrors('password');
        $this->actingAs($super)->post(route('pengguna-cms.store'), [
            'name' => 'Admin Konten', 'email' => 'Konten@LSPP306.com', 'password' => PCMS_PW, 'password_confirmation' => PCMS_PW, 'peran' => 'root',
        ])->assertSessionHasErrors('peran');

        $this->actingAs($super)->post(route('pengguna-cms.store'), [
            'name' => 'Admin Konten', 'email' => 'Konten@LSPP306.com', 'password' => PCMS_PW, 'password_confirmation' => PCMS_PW, 'peran' => User::ADMIN,
        ])->assertRedirect(route('pengguna-cms.index'))->assertSessionHasNoErrors();

        $baru = User::where('email', 'konten@lspp306.com')->firstOrFail();
        expect($baru->peranCms())->toBe(User::ADMIN)->and(Hash::check(PCMS_PW, $baru->password))->toBeTrue();

        $this->actingAs($super)->get(route('pengguna-cms.index'))
            ->assertSee('Admin Konten')->assertSee('Kepala LSP')->assertDontSee('Public API');

        // Akun non-CMS tidak bisa dibuka/diubah/dihapus lewat URL.
        $api = User::where('name', 'Public API')->first();
        $this->actingAs($super)->get(route('pengguna-cms.edit', $api))->assertNotFound();
        $this->actingAs($super)->delete(route('pengguna-cms.destroy', $api))->assertNotFound();
        expect($api->fresh())->not->toBeNull();
    });

    it('ubah nama/peran/password; nama baru langsung tampil sebagai penandatangan APL.01', function () {
        $super = pcmsUser(User::SUPER_ADMIN);
        $admin = pcmsUser(User::ADMIN, ['name' => 'Super Admin']);
        $admin->createToken('x');

        $this->actingAs($super)->put(route('pengguna-cms.update', $admin), [
            'name' => 'Budi Reviewer', 'email' => $admin->email, 'password' => '', 'password_confirmation' => '', 'peran' => User::SUPER_ADMIN,
        ])->assertSessionHasNoErrors();
        expect($admin->fresh()->peranCms())->toBe(User::SUPER_ADMIN)->and($admin->tokens()->count())->toBe(1);

        $this->actingAs($super)->put(route('pengguna-cms.update', $admin), [
            'name' => 'Budi Reviewer', 'email' => $admin->email, 'password' => PCMS_PW, 'password_confirmation' => PCMS_PW, 'peran' => User::SUPER_ADMIN,
        ])->assertSessionHasNoErrors();
        expect(Hash::check(PCMS_PW, $admin->fresh()->password))->toBeTrue()
            ->and($admin->tokens()->count())->toBe(0); // password diganti orang lain -> sesi/token dicabut

        // Nama penandatangan APL.01 diambil dari relasi pengguna (bukan disalin) -> ikut berubah.
        $d = new DokumenPenilaian(['direview_oleh_user_id' => $admin->id]);
        $d->direview_oleh_user_id = $admin->id;
        expect($d->direviewOlehUser->name)->toBe('Budi Reviewer');
    });

    it('minimal 1 super admin: tidak bisa dihapus/diturunkan bila terakhir; tidak bisa hapus/ubah peran diri sendiri', function () {
        $super = pcmsUser(User::SUPER_ADMIN);
        $super2 = pcmsUser(User::SUPER_ADMIN);
        $admin = pcmsUser(User::ADMIN);

        // Diri sendiri.
        $this->actingAs($super)->delete(route('pengguna-cms.destroy', $super))->assertSessionHasErrors('pengguna');
        $this->actingAs($super)->put(route('pengguna-cms.update', $super), [
            'name' => $super->name, 'email' => $super->email, 'peran' => User::ADMIN,
        ])->assertSessionHasErrors('peran');

        // Hapus super admin kedua -> boleh (masih tersisa 1).
        $this->actingAs($super)->delete(route('pengguna-cms.destroy', $super2))->assertSessionHasNoErrors();
        expect(User::role(User::SUPER_ADMIN)->count())->toBe(1);

        // Sekarang $super satu-satunya: admin dinaikkan jadi super admin, lalu ia mencoba menghapus/menurunkan $super.
        $this->actingAs($super)->put(route('pengguna-cms.update', $admin), [
            'name' => $admin->name, 'email' => $admin->email, 'peran' => User::SUPER_ADMIN,
        ])->assertSessionHasNoErrors();
        $this->actingAs($admin->fresh())->delete(route('pengguna-cms.destroy', $super))->assertSessionHasNoErrors();
        expect(User::role(User::SUPER_ADMIN)->pluck('id')->all())->toBe([$admin->id]);

        // Super admin terakhir tidak bisa diturunkan / dihapus oleh siapa pun.
        $super3 = pcmsUser(User::SUPER_ADMIN);
        $this->actingAs($super3)->delete(route('pengguna-cms.destroy', $admin))->assertSessionHasNoErrors(); // masih ada $super3
        $this->actingAs($super3)->delete(route('pengguna-cms.destroy', $super3))->assertSessionHasErrors('pengguna');
        expect(User::role(User::SUPER_ADMIN)->count())->toBe(1);
    });

    it('hapus = soft delete: tidak bisa login, nama tetap di riwayat, email bisa dipakai lagi', function () {
        $super = pcmsUser(User::SUPER_ADMIN);
        $admin = pcmsUser(User::ADMIN, ['name' => 'Reviewer Lama', 'email' => 'lama@lspp306.com', 'password' => PCMS_PW]);

        $this->actingAs($super)->delete(route('pengguna-cms.destroy', $admin))->assertSessionHasNoErrors();

        $terhapus = User::withTrashed()->find($admin->id);
        expect($terhapus->trashed())->toBeTrue()->and($terhapus->name)->toBe('Reviewer Lama')->and($terhapus->email)->not->toBe('lama@lspp306.com');

        // Riwayat tetap menampilkan nama.
        $d = new DokumenPenilaian;
        $d->direview_oleh_user_id = $admin->id;
        expect($d->direviewOlehUser?->name)->toBe('Reviewer Lama');

        // Tidak bisa login.
        auth()->logout();
        $this->post('/login', ['email' => 'lama@lspp306.com', 'password' => PCMS_PW]);
        $this->assertGuest();

        // Email lama dapat dipakai akun baru.
        $this->actingAs($super)->post(route('pengguna-cms.store'), [
            'name' => 'Reviewer Baru', 'email' => 'lama@lspp306.com', 'password' => PCMS_PW, 'password_confirmation' => PCMS_PW, 'peran' => User::ADMIN,
        ])->assertSessionHasNoErrors();
    });
});
