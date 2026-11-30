<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * Pengguna CMS. Peran:
 * - super-admin : seluruh CMS (operasional sertifikasi, pengguna, konten);
 * - admin       : hanya menu "Content Website".
 * User tanpa salah satu peran tsb (mis. akun token API website) tidak dapat memakai CMS.
 * Dihapus = soft delete (nama tetap tampil di riwayat; tidak dapat login).
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use Notifiable;
    use SoftDeletes;

    public const SUPER_ADMIN = 'super-admin';

    public const ADMIN = 'admin';

    /** Peran pengguna CMS => label. */
    public const PERAN_CMS = [
        self::SUPER_ADMIN => 'Super Admin',
        self::ADMIN => 'Admin',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function dokumenPenilaianDireview()
    {
        return $this->hasMany(DokumenPenilaian::class, 'direview_oleh_user_id');
    }

    /** Hanya pengguna CMS (punya peran admin / super-admin). */
    public function scopePenggunaCms(Builder $query): Builder
    {
        return $query->whereHas('roles', fn ($q) => $q->whereIn('name', array_keys(self::PERAN_CMS)));
    }

    /** Peran CMS utama ('super-admin' mengalahkan 'admin'), null bila bukan pengguna CMS. */
    public function peranCms(): ?string
    {
        foreach (array_keys(self::PERAN_CMS) as $peran) {
            if ($this->hasRole($peran)) {
                return $peran;
            }
        }

        return null;
    }

    public function superAdmin(): bool
    {
        return $this->hasRole(self::SUPER_ADMIN);
    }
}
