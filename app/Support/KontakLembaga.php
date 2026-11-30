<?php

namespace App\Support;

use App\Models\Pengaturan;
use App\Models\User;

/**
 * Kontak lembaga yang tampil di website (footer "Kontak Kami" & tombol WhatsApp mengambang).
 * Satu set data, disimpan di tabel pengaturan (key-value + cache) sehingga dapat diubah dari CMS tanpa deploy.
 * Nilai bawaan = isi website sebelum fitur ini ada, jadi tampilan tidak berubah sebelum diatur.
 */
class KontakLembaga
{
    public const KUNCI = 'website.kontak';

    public const BAWAAN = [
        'nama' => 'Admin LSPP306',
        'whatsapp' => '6282249628093',
        'email' => 'tigapuluhjuni@gmail.com',
        'alamat' => 'Jl. Raya Mabes Hankam No. 3, RT.13/RW.2, Bambu Apus, Kec. Cipayung, Kota Jakarta Timur, Daerah Khusus Ibukota Jakarta 13890',
        'pesan_wa' => 'Halo Admin LSPP306, saya ingin bertanya tentang sertifikasi.',
        'google_maps_url' => null,
        'instagram_url' => null,
        'linkedin_url' => null,
        'youtube_url' => null,
    ];

    /** Media sosial di footer: field => [label, host yang diterima]. Menambah platform cukup menambah baris. */
    public const SOSMED = [
        'instagram_url' => ['Instagram', ['instagram.com', 'www.instagram.com']],
        'linkedin_url' => ['LinkedIn', ['linkedin.com', 'www.linkedin.com', 'id.linkedin.com']],
        'youtube_url' => ['YouTube', ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be']],
    ];

    /** Host tautan Google Maps yang diterima (alamat di footer dibuka di tab baru). */
    public const HOST_MAPS = ['google.com', 'www.google.com', 'maps.google.com', 'google.co.id', 'www.google.co.id', 'maps.google.co.id', 'goo.gl', 'maps.app.goo.gl'];

    /** Data tersimpan digabung dengan bawaan (kunci tak dikenal diabaikan). */
    public static function ambil(): array
    {
        $simpan = (array) (Pengaturan::ambil(self::KUNCI, []) ?? []);

        return [
            ...self::BAWAAN,
            ...array_intersect_key($simpan, self::BAWAAN),
            'diubah_oleh' => $simpan['diubah_oleh'] ?? null,
            'diubah_at' => $simpan['diubah_at'] ?? null,
        ];
    }

    /** @param  array{nama: string, whatsapp: string, email: string, alamat: string, pesan_wa: ?string, google_maps_url?: ?string, instagram_url?: ?string, linkedin_url?: ?string, youtube_url?: ?string}  $data  sudah tervalidasi */
    public static function simpan(array $data, User $oleh): void
    {
        Pengaturan::simpan(self::KUNCI, [
            'nama' => trim($data['nama']),
            'whatsapp' => self::normalisasiWhatsapp($data['whatsapp']),
            'email' => mb_strtolower(trim($data['email'])),
            'alamat' => trim(preg_replace('/\s+/u', ' ', $data['alamat'])),
            'pesan_wa' => filled($data['pesan_wa'] ?? null) ? trim($data['pesan_wa']) : null,
            'google_maps_url' => filled($data['google_maps_url'] ?? null) ? trim($data['google_maps_url']) : null,
            ...collect(self::SOSMED)->mapWithKeys(fn ($_, $f) => [$f => filled($data[$f] ?? null) ? trim($data[$f]) : null])->all(),
            'diubah_oleh' => $oleh->name,
            'diubah_at' => now()->toIso8601String(),
        ]);
    }

    /** Tautan media sosial sah: https & host milik platform tsb (cegah phishing / javascript:). */
    public static function sosmedSah(string $field, string $url): bool
    {
        $u = parse_url(trim($url));

        return ($u['scheme'] ?? '') === 'https'
            && in_array(strtolower($u['host'] ?? ''), self::SOSMED[$field][1] ?? [], true)
            && trim($u['path'] ?? '', '/') !== '';
    }

    /** Tautan media sosial yang sah saja: [field => url|null]. */
    public static function sosmed(array $kontak): array
    {
        return collect(self::SOSMED)->mapWithKeys(fn ($_, $f) => [
            $f => filled($kontak[$f] ?? null) && self::sosmedSah($f, $kontak[$f]) ? $kontak[$f] : null,
        ])->all();
    }

    /** Tautan sah: https, host Google Maps (cegah tautan phishing / javascript: dari input CMS). */
    public static function mapsSah(string $url): bool
    {
        $u = parse_url(trim($url));
        if (($u['scheme'] ?? '') !== 'https' || ! in_array(strtolower($u['host'] ?? ''), self::HOST_MAPS, true)) {
            return false;
        }
        $host = strtolower($u['host']);
        $path = $u['path'] ?? '';

        // google.com/google.co.id hanya untuk /maps...; goo.gl hanya /maps/...; maps.* & maps.app.goo.gl bebas.
        return match (true) {
            str_starts_with($host, 'maps.') => true,
            $host === 'goo.gl' => str_starts_with($path, '/maps/'),
            default => str_starts_with($path, '/maps'),
        };
    }

    /** "0822-4962-8093" / "+62 822 4962 8093" / "6282249628093" -> "6282249628093" (format wa.me). */
    public static function normalisasiWhatsapp(string $nomor): string
    {
        $angka = preg_replace('/\D/', '', $nomor);

        return str_starts_with($angka, '0') ? '62'.substr($angka, 1) : $angka;
    }

    /** Nomor sah: Indonesia, 62 + 8xx, total 10-15 digit. */
    public static function whatsappSah(string $nomor): bool
    {
        return (bool) preg_match('/^628\d{7,12}$/', self::normalisasiWhatsapp($nomor));
    }

    /** "6282249628093" -> "+62 822-4962-8093" (untuk ditampilkan). */
    public static function formatWhatsapp(string $nomor): string
    {
        $lokal = substr($nomor, 2);

        return '+62 '.implode('-', array_filter([substr($lokal, 0, 3), substr($lokal, 3, 4), substr($lokal, 7)]));
    }

    public static function urlWhatsapp(array $kontak): string
    {
        $pesan = $kontak['pesan_wa'] ?? null;

        return 'https://wa.me/'.$kontak['whatsapp'].($pesan ? '?text='.rawurlencode($pesan) : '');
    }
}
