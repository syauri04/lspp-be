<?php

use App\Models\User;

// Pendaftaran mandiri CMS ditutup: akun hanya dibuat super admin (CMS > Pengguna CMS).
test('halaman & proses pendaftaran mandiri CMS tidak tersedia', function () {
    $this->get('/register')->assertNotFound();

    $this->post('/register', [
        'name' => 'Penyusup',
        'email' => 'penyusup@example.com',
        'password' => 'Password#123',
        'password_confirmation' => 'Password#123',
    ])->assertStatus(404);

    $this->assertGuest();
    expect(User::where('email', 'penyusup@example.com')->exists())->toBeFalse();
});
