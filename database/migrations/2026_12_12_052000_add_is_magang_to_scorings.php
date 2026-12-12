<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* ═══════════════════════════════════════════════════════════════
   ★ JURI MAGANG (Opsi A) — flag per baris nilai
   Menambah kolom is_magang di tabel scorings.
   - false (default) = nilai juri resmi (semua data lama aman).
   - true            = nilai milik juri magang (tidak dihitung di hasil resmi).
   ═══════════════════════════════════════════════════════════════ */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scorings', function (Blueprint $table) {
            if (!Schema::hasColumn('scorings', 'is_magang')) {
                $table->boolean('is_magang')->default(false)->after('juri_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('scorings', function (Blueprint $table) {
            if (Schema::hasColumn('scorings', 'is_magang')) {
                $table->dropColumn('is_magang');
            }
        });
    }
};