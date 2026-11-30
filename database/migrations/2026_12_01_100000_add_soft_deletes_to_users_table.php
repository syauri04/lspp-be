<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hapus pengguna CMS = soft delete: akun tidak bisa login lagi, tetapi namanya tetap tampil di riwayat
 * (review APL.01, penjadwalan, verifikasi pembayaran, penerbitan sertifikat). Hard delete akan gagal
 * (FK restrict di jadwal_asesmens/dokumen_penilaians) atau menghapus jejak pelaku (FK nullOnDelete).
 * Kolom nullable: data lama aman.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
