<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gambar bagan struktur organisasi di halaman "Tentang Kami" website (diunggah dari CMS).
 * Kolom nullable: data lama aman; selama kosong website memakai gambar bawaan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('about_pages', function (Blueprint $table) {
            $table->string('struktur_organisasi')->nullable()->after('image_mission');
        });
    }

    public function down(): void
    {
        Schema::table('about_pages', function (Blueprint $table) {
            $table->dropColumn('struktur_organisasi');
        });
    }
};
