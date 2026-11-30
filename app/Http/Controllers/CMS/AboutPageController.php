<?php

namespace App\Http\Controllers\CMS;

use App\Http\Controllers\Controller;
use App\Models\AboutPage;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AboutPageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit()
    {
        $data = AboutPage::first();

        return view(
            'cms.about-page.form',
            compact('data')
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([

            'title_id' => 'required',
            'title_en' => 'required',

            'desc_home_id' => 'nullable',
            'desc_home_en' => 'nullable',

            'desc_detail_id' => 'nullable',
            'desc_detail_en' => 'nullable',

            'vision_id' => 'nullable',
            'vision_en' => 'nullable',

            'mission_id' => 'nullable',
            'mission_en' => 'nullable',

            'image_vision' => 'nullable|image',
            'image_mission' => 'nullable|image',

            'background_image' => 'nullable|image',

            // Bagan struktur organisasi: hanya gambar raster (tanpa SVG -> cegah XSS), maks 5 MB.
            'struktur_organisasi' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $about = AboutPage::first();

        if (! $about) {
            $about = new AboutPage;
        }
        $visionImage = $about->image_vision;

        if ($request->hasFile('image_vision')) {

            if (
                $about->image_vision &&
                file_exists(public_path($about->image_vision))
            ) {
                unlink(public_path($about->image_vision));
            }

            $image = $request->file('image_vision');

            $filename = 'vision-'.time().'.'.
                $image->getClientOriginalExtension();

            $image->move(
                public_path('uploads/about'),
                $filename
            );

            $visionImage =
                'uploads/about/'.$filename;
        }

        $missionImage = $about->image_mission;

        if ($request->hasFile('image_mission')) {

            if (
                $about->image_mission &&
                file_exists(public_path($about->image_mission))
            ) {
                unlink(public_path($about->image_mission));
            }

            $image = $request->file('image_mission');

            $filename = 'mission-'.time().'.'.
                $image->getClientOriginalExtension();

            $image->move(
                public_path('uploads/about'),
                $filename
            );

            $missionImage =
                'uploads/about/'.$filename;
        }

        $backgroundImage = $about->background_image;

        if ($request->hasFile('background_image')) {

            if (
                $about->background_image &&
                file_exists(public_path($about->background_image))
            ) {
                unlink(public_path($about->background_image));
            }

            $image = $request->file('background_image');

            $filename = time().'.'.
                $image->getClientOriginalExtension();

            $image->move(
                public_path('uploads/about'),
                $filename
            );

            $backgroundImage =
                'uploads/about/'.$filename;
        }

        $about->title = [
            'id' => $request->title_id,
            'en' => $request->title_en,
        ];

        $about->desc_home = [
            'id' => $request->desc_home_id,
            'en' => $request->desc_home_en,
        ];

        $about->desc_detail = [
            'id' => $request->desc_detail_id,
            'en' => $request->desc_detail_en,
        ];

        $about->vision = [
            'id' => $request->vision_id,
            'en' => $request->vision_en,
        ];

        $about->mission = [
            'id' => $request->mission_id,
            'en' => $request->mission_en,
        ];

        $strukturLama = null;
        if ($request->hasFile('struktur_organisasi')) {
            $strukturLama = $about->struktur_organisasi;
            $about->struktur_organisasi = $this->simpanGambar($request->file('struktur_organisasi'), 'struktur-organisasi');
        }

        $about->background_image = $backgroundImage;
        $about->image_vision = $visionImage;

        $about->image_mission = $missionImage;

        $about->save();
        $this->hapusGambar($strukturLama); // setelah tersimpan: gagal simpan tidak menghilangkan gambar lama

        return redirect()
            ->back()
            ->with(
                'success',
                'Tentang Kami updated successfully'
            );
    }

    /**
     * Simpan gambar ke public/uploads/about dengan nama acak; ekstensi dari isi berkas (bukan nama
     * kiriman klien), sehingga nama/ekstensi berbahaya tidak pernah dipakai.
     */
    private function simpanGambar(UploadedFile $file, string $awalan): string
    {
        $nama = $awalan.'-'.Str::uuid().'.'.($file->guessExtension() ?: 'png');
        $file->move(public_path('uploads/about'), $nama);

        return 'uploads/about/'.$nama;
    }

    /** Hapus gambar lama; hanya di dalam folder uploads/about (jaga-jaga terhadap path yang dimanipulasi). */
    private function hapusGambar(?string $path): void
    {
        if (! $path || ! str_starts_with($path, 'uploads/about/') || str_contains($path, '..')) {
            return;
        }
        File::delete(public_path($path));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
