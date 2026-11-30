<?php

namespace App\Services\Cms;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya tempat perubahan pengguna CMS (admin / super admin).
 * Aturan yang dijaga di sini (bukan hanya di tampilan):
 * - selalu tersisa minimal 1 super admin (hapus / turunkan peran ditolak bila super admin terakhir);
 *   dicek di dalam transaksi dengan mengunci baris super admin, sehingga dua permintaan bersamaan
 *   tidak bisa menghapus dua super admin terakhir sekaligus;
 * - pengguna tidak dapat menghapus / mengubah peran dirinya sendiri (cegah terkunci dari CMS);
 * - satu pengguna = satu peran CMS (peran lain milik pengguna tsb, bila ada, tidak disentuh);
 * - hapus = soft delete: nama tetap di riwayat; email dibebaskan; sesi & token dicabut.
 */
class KelolaPenggunaCms
{
    /** @param  array{name: string, email: string, password: string, peran: string}  $data */
    public function buat(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => trim($data['name']),
                'email' => mb_strtolower(trim($data['email'])),
                'password' => $data['password'],
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole($data['peran']);

            return $user;
        });
    }

    /** @param  array{name: string, email: string, password?: ?string, peran: string}  $data */
    public function ubah(User $user, array $data, User $pelaku): User
    {
        return DB::transaction(function () use ($user, $data, $pelaku) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $peranLama = $user->peranCms();

            if ($peranLama !== $data['peran']) {
                if ($user->is($pelaku)) {
                    throw ValidationException::withMessages(['peran' => 'Anda tidak dapat mengubah peran akun Anda sendiri.']);
                }
                if ($peranLama === User::SUPER_ADMIN) {
                    $this->pastikanBukanSuperAdminTerakhir($user, 'peran', 'Tidak dapat menurunkan peran: minimal harus ada 1 super admin.');
                }
                $user->removeRole(...array_keys(User::PERAN_CMS));
                $user->assignRole($data['peran']);
            }

            $user->name = trim($data['name']);
            $user->email = mb_strtolower(trim($data['email']));
            $gantiPassword = filled($data['password'] ?? null);
            if ($gantiPassword) {
                $user->password = $data['password'];
            }
            $user->save();

            // Password diganti oleh orang lain -> keluarkan semua sesi pengguna tsb.
            if ($gantiPassword && ! $user->is($pelaku)) {
                $this->cabutSesi($user);
            }

            return $user;
        });
    }

    public function hapus(User $user, User $pelaku): void
    {
        DB::transaction(function () use ($user, $pelaku) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($user->is($pelaku)) {
                throw ValidationException::withMessages(['pengguna' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
            }
            if ($user->superAdmin()) {
                $this->pastikanBukanSuperAdminTerakhir($user, 'pengguna', 'Super admin terakhir tidak dapat dihapus: minimal harus ada 1 super admin.');
            }

            // Bebaskan email agar dapat dipakai akun baru; nama tetap untuk riwayat.
            $user->forceFill([
                'email' => 'dihapus-'.$user->id.'-'.Str::lower(Str::random(8)).'@pengguna-dihapus.invalid',
                'remember_token' => null,
            ])->save();
            $this->cabutSesi($user);
            $user->delete();
        });
    }

    /** Jumlah super admin aktif (tidak dihapus). */
    public function jumlahSuperAdmin(): int
    {
        return User::role(User::SUPER_ADMIN)->count();
    }

    private function pastikanBukanSuperAdminTerakhir(User $user, string $kunci, string $pesan): void
    {
        // Kunci semua baris super admin agar pengecekan & perubahan atomik.
        $ids = User::role(User::SUPER_ADMIN)->lockForUpdate()->pluck('id');
        if ($ids->count() <= 1 && $ids->contains($user->id)) {
            throw ValidationException::withMessages([$kunci => $pesan]);
        }
    }

    private function cabutSesi(User $user): void
    {
        $user->tokens()->delete();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }
}
