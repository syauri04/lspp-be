<?php

use App\Models\User;
use App\Support\KontakLembaga;

it('API publik mengembalikan kontak bawaan tanpa token, dengan cache header & tanpa data internal', function () {
    $this->getJson('/api/kontak')
        ->assertOk()
        ->assertHeader('Cache-Control', 'max-age=300, public')
        ->assertExactJson(['success' => true, 'data' => [
            'nama' => 'Admin LSPP306',
            'email' => 'tigapuluhjuni@gmail.com',
            'alamat' => KontakLembaga::BAWAAN['alamat'],
            'google_maps_url' => null,
            'sosmed' => ['instagram' => null, 'linkedin' => null, 'youtube' => null],
            'whatsapp' => [
                'nomor' => '6282249628093',
                'tampil' => '+62 822-4962-8093',
                'url' => 'https://wa.me/6282249628093?text='.rawurlencode(KontakLembaga::BAWAAN['pesan_wa']),
            ],
        ]]);
});

it('admin CMS mengubah kontak: nomor dinormalisasi, email huruf kecil, langsung tampil di API', function () {
    $admin = User::factory()->create(['name' => 'Admin Konten']);

    $this->actingAs($admin)->get(route('kontak-website.edit'))->assertOk()->assertSee('+62 822-4962-8093');

    $this->actingAs($admin)->put(route('kontak-website.update'), [
        'nama' => '  CS LSPP 306 ',
        'whatsapp' => '0812 3456-7890',
        'email' => 'Info@LSPP306.com',
        'alamat' => "Jl. Contoh No. 1\n  Jakarta",
        'pesan_wa' => '',
    ])->assertRedirect(route('kontak-website.edit'))->assertSessionHasNoErrors();

    $this->getJson('/api/kontak')
        ->assertJsonPath('data.nama', 'CS LSPP 306')
        ->assertJsonPath('data.email', 'info@lspp306.com')
        ->assertJsonPath('data.alamat', 'Jl. Contoh No. 1 Jakarta')
        ->assertJsonPath('data.whatsapp.nomor', '6281234567890')
        ->assertJsonPath('data.whatsapp.tampil', '+62 812-3456-7890')
        ->assertJsonPath('data.whatsapp.url', 'https://wa.me/6281234567890')
        ->assertJsonMissingPath('data.diubah_oleh');

    $this->actingAs($admin)->get(route('kontak-website.edit'))->assertSee('Terakhir diubah oleh Admin Konten');
});

it('menolak input tidak valid dan tamu tidak bisa mengakses CMS', function () {
    $admin = User::factory()->create();
    $sah = ['nama' => 'Admin', 'whatsapp' => '081234567890', 'email' => 'a@b.co', 'alamat' => 'Jakarta', 'pesan_wa' => null];

    foreach ([
        'whatsapp' => ['12345', '+1 202 555 0100', '0212345678'],   // terlalu pendek, luar negeri, bukan seluler
        'email' => ['bukan-email'],
        'nama' => [''],
        'alamat' => [str_repeat('a', 501)],
        'pesan_wa' => [str_repeat('a', 301)],
    ] as $field => $salah) {
        foreach ($salah as $nilai) {
            $this->actingAs($admin)->put(route('kontak-website.update'), [...$sah, $field => $nilai])->assertSessionHasErrors($field);
        }
    }
    expect(KontakLembaga::ambil()['nama'])->toBe('Admin LSPP306');

    auth()->logout();
    $this->get(route('kontak-website.edit'))->assertRedirect();
    $this->put(route('kontak-website.update'), $sah)->assertRedirect();
    expect(KontakLembaga::ambil()['nama'])->toBe('Admin LSPP306');
});

it('URL Google Maps opsional: hanya https dari domain Google Maps yang diterima', function () {
    $admin = User::factory()->create();
    $sah = ['nama' => 'Admin', 'whatsapp' => '081234567890', 'email' => 'a@b.co', 'alamat' => 'Jakarta', 'pesan_wa' => null];

    foreach ([
        'https://maps.app.goo.gl/AbCdEf123',
        'https://www.google.com/maps/place/LSP+306/@-6.3,106.9,17z',
        'https://maps.google.com/?q=-6.3,106.9',
        'https://goo.gl/maps/AbCdEf',
        'https://www.google.co.id/maps/place/x',
    ] as $url) {
        $this->actingAs($admin)->put(route('kontak-website.update'), [...$sah, 'google_maps_url' => $url])->assertSessionHasNoErrors();
        $this->getJson('/api/kontak')->assertJsonPath('data.google_maps_url', $url);
    }

    foreach ([
        'http://maps.app.goo.gl/AbCdEf',          // bukan https
        'javascript:alert(1)',
        'https://evil.com/maps/x',                // domain lain
        'https://maps.app.goo.gl.evil.com/x',     // menyamar
        'https://www.google.com/search?q=lsp',    // google tapi bukan maps
        'https://goo.gl/AbCdEf',                  // shortlink non-maps
        'bukan url',
    ] as $url) {
        $this->actingAs($admin)->put(route('kontak-website.update'), [...$sah, 'google_maps_url' => $url])->assertSessionHasErrors('google_maps_url');
    }

    // Dikosongkan -> tidak ada tautan.
    $this->actingAs($admin)->put(route('kontak-website.update'), [...$sah, 'google_maps_url' => ''])->assertSessionHasNoErrors();
    $this->getJson('/api/kontak')->assertJsonPath('data.google_maps_url', null);
});

it('media sosial footer opsional: hanya https dari domain platformnya, kosong = tidak tampil', function () {
    $admin = User::factory()->create();
    $sah = ['nama' => 'Admin', 'whatsapp' => '081234567890', 'email' => 'a@b.co', 'alamat' => 'Jakarta', 'pesan_wa' => null];

    $this->getJson('/api/kontak')->assertJsonPath('data.sosmed', ['instagram' => null, 'linkedin' => null, 'youtube' => null]);

    $this->actingAs($admin)->put(route('kontak-website.update'), [...$sah,
        'instagram_url' => 'https://www.instagram.com/lsppariwisata_306/',
        'linkedin_url' => 'https://id.linkedin.com/company/lspp306',
        'youtube_url' => '',
    ])->assertSessionHasNoErrors();
    $this->getJson('/api/kontak')->assertJsonPath('data.sosmed', [
        'instagram' => 'https://www.instagram.com/lsppariwisata_306/',
        'linkedin' => 'https://id.linkedin.com/company/lspp306',
        'youtube' => null,
    ]);

    foreach ([
        'instagram_url' => ['http://instagram.com/x', 'https://evil.com/instagram', 'https://instagram.com.evil.com/x', 'https://www.instagram.com/', 'javascript:alert(1)'],
        'linkedin_url' => ['https://www.instagram.com/x', 'https://linkedin.com.evil.com/x'],
        'youtube_url' => ['https://youtube.evil.com/x', 'ftp://youtube.com/x'],
    ] as $field => $salah) {
        foreach ($salah as $url) {
            $this->actingAs($admin)->put(route('kontak-website.update'), [...$sah, $field => $url])->assertSessionHasErrors($field);
        }
    }
    $this->actingAs($admin)->put(route('kontak-website.update'), [...$sah, 'youtube_url' => 'https://youtu.be/abc123'])->assertSessionHasNoErrors();
    $this->getJson('/api/kontak')->assertJsonPath('data.sosmed.youtube', 'https://youtu.be/abc123');
});
