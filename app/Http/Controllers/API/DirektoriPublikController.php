<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Asesor;
use App\Models\PenerbitanSertifikasi;
use App\Models\Sertifikat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Direktori publik halaman "Tentang Kami" website: daftar asesor & pemegang sertifikat.
 * Publik (tanpa token) + rate limit per IP; hanya field yang memang untuk publik:
 * - asesor: nama, no. registrasi, foto (tanpa email/telepon), hanya yang aktif;
 * - sertifikat: nama, no. sertifikat, skema, masa berlaku (tanpa no. blanko), hanya yang proses
 *   penerbitannya selesai dan tidak dicabut.
 * Selalu dipaginasi di server (per_page dibatasi) agar tetap ringan berapa pun jumlah datanya.
 */
class DirektoriPublikController extends Controller
{
    public function asesor(Request $request): JsonResponse
    {
        $q = $this->validasi($request, maksPerHalaman: 50, bawaan: 20);

        $halaman = Asesor::query()
            ->where('status', 'aktif')
            ->when($q['search'] !== '', function ($query) use ($q) {
                $kata = '%'.addcslashes($q['search'], '%_\\').'%';
                $query->where(fn ($w) => $w->where('nama', 'like', $kata)->orWhere('nomor_registrasi', 'like', $kata));
            })
            ->orderBy('nama')
            ->orderBy('id')
            ->paginate($q['per_page'], ['id', 'nama', 'nomor_registrasi', 'photo'], 'page', $q['page']);

        return $this->respons($halaman, fn (Asesor $a) => [
            'nama' => $a->nama,
            'nomor_registrasi' => $a->nomor_registrasi,
            'foto' => $a->photo ? asset($a->photo) : null,
        ]);
    }

    public function pemegangSertifikat(Request $request): JsonResponse
    {
        $q = $this->validasi($request, maksPerHalaman: 20, bawaan: 10);

        $halaman = Sertifikat::query()
            ->where('status', Sertifikat::BERLAKU)
            ->whereHas('penerbitan', fn ($p) => $p->where('status', PenerbitanSertifikasi::SELESAI))
            ->orderByDesc('tanggal_aktif')
            ->orderByDesc('id')
            ->paginate($q['per_page'], ['id', 'nama_pemegang', 'no_sertifikat', 'skema_judul', 'tanggal_aktif', 'tanggal_expired', 'status'], 'page', $q['page']);

        return $this->respons($halaman, fn (Sertifikat $s) => [
            'nama' => $s->nama_pemegang,
            'no_sertifikat' => $s->no_sertifikat,
            'skema' => $s->skema_judul,
            'tanggal_aktif' => $s->tanggal_aktif->toDateString(),
            'tanggal_expired' => $s->tanggal_expired->toDateString(),
            'berlaku' => $s->berlaku(),
        ]);
    }

    /** @return array{search: string, page: int, per_page: int} */
    private function validasi(Request $request, int $maksPerHalaman, int $bawaan): array
    {
        $v = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.$maksPerHalaman],
        ]);

        return [
            'search' => trim((string) ($v['search'] ?? '')),
            'page' => (int) ($v['page'] ?? 1),
            'per_page' => (int) ($v['per_page'] ?? $bawaan),
        ];
    }

    private function respons(LengthAwarePaginator $halaman, callable $baris): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $halaman->getCollection()->map($baris)->values(),
            'meta' => [
                'current_page' => $halaman->currentPage(),
                'last_page' => $halaman->lastPage(),
                'per_page' => $halaman->perPage(),
                'total' => $halaman->total(),
            ],
        ])->header('Cache-Control', 'public, max-age=300');
    }
}
