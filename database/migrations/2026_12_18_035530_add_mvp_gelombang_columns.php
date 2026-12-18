<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /* ★ MVP GELOMBANG — akses pengiriman MVP tambahan per peserta.
           Semua perubahan dilindungi cek hasColumn agar aman dijalankan ulang. */

        if (!Schema::hasColumn('pesertas', 'mvp_extra_quota')) {
            Schema::table('pesertas', function (Blueprint $table) {
                $table->unsignedInteger('mvp_extra_quota')->default(0);
            });
        }

        if (!Schema::hasColumn('pesertas', 'mvp_submit_count')) {
            Schema::table('pesertas', function (Blueprint $table) {
                $table->unsignedInteger('mvp_submit_count')->default(0);
            });
        }

        if (!Schema::hasColumn('ikans', 'mvp_batch')) {
            Schema::table('ikans', function (Blueprint $table) {
                $table->unsignedInteger('mvp_batch')->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pesertas', 'mvp_extra_quota')) {
            Schema::table('pesertas', function (Blueprint $table) {
                $table->dropColumn('mvp_extra_quota');
            });
        }

        if (Schema::hasColumn('pesertas', 'mvp_submit_count')) {
            Schema::table('pesertas', function (Blueprint $table) {
                $table->dropColumn('mvp_submit_count');
            });
        }

        if (Schema::hasColumn('ikans', 'mvp_batch')) {
            Schema::table('ikans', function (Blueprint $table) {
                $table->dropColumn('mvp_batch');
            });
        }
    }
};