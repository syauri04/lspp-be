<?php

namespace App\Http\Controllers\CMS;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Cms\KelolaPenggunaCms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Manajemen pengguna CMS (super admin & admin). Route dijaga role:super-admin.
 * Hanya pengguna ber-peran CMS yang dapat dilihat/diubah di sini; akun lain (mis. akun token API
 * website) tidak tampil dan tidak dapat dibuka lewat URL. Aturan bisnis di KelolaPenggunaCms.
 */
class PenggunaCmsController extends Controller
{
    public function __construct(private KelolaPenggunaCms $kelola) {}

    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));
        $peran = $request->query('peran');

        $pengguna = User::query()
            ->penggunaCms()
            ->with('roles:id,name')
            ->when($cari !== '', function ($q) use ($cari) {
                $kata = '%'.addcslashes(mb_substr($cari, 0, 100), '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $kata)->orWhere('email', 'like', $kata));
            })
            ->when(isset(User::PERAN_CMS[$peran]), fn ($q) => $q->role($peran))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('cms.pengguna-cms.index', [
            'pengguna' => $pengguna,
            'jumlahSuperAdmin' => $this->kelola->jumlahSuperAdmin(),
        ]);
    }

    public function create(): View
    {
        return view('cms.pengguna-cms.form', ['pengguna' => new User, 'peranSaatIni' => User::ADMIN]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->kelola->buat($request->validate($this->aturan(null)));

        return redirect()->route('pengguna-cms.index')->with('success', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    public function edit(User $pengguna): View
    {
        $this->pastikanPenggunaCms($pengguna);

        return view('cms.pengguna-cms.form', ['pengguna' => $pengguna, 'peranSaatIni' => $pengguna->peranCms()]);
    }

    public function update(Request $request, User $pengguna): RedirectResponse
    {
        $this->pastikanPenggunaCms($pengguna);
        $user = $this->kelola->ubah($pengguna, $request->validate($this->aturan($pengguna)), $request->user());

        return redirect()->route('pengguna-cms.index')->with('success', "Pengguna {$user->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $pengguna): RedirectResponse
    {
        $this->pastikanPenggunaCms($pengguna);
        $nama = $pengguna->name;
        $this->kelola->hapus($pengguna, $request->user());

        return redirect()->route('pengguna-cms.index')->with('success', "Pengguna {$nama} berhasil dihapus.");
    }

    private function aturan(?User $pengguna): array
    {
        $password = Password::min(8)->mixedCase()->numbers()->symbols();

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($pengguna?->id)],
            'password' => $pengguna ? ['nullable', 'string', 'max:255', 'confirmed', $password] : ['required', 'string', 'max:255', 'confirmed', $password],
            'peran' => ['required', Rule::in(array_keys(User::PERAN_CMS))],
        ];
    }

    /** Akun non-CMS (mis. akun token API website) tidak boleh dibuka/diubah/dihapus dari sini. */
    private function pastikanPenggunaCms(User $pengguna): void
    {
        abort_if($pengguna->peranCms() === null, 404);
    }
}
