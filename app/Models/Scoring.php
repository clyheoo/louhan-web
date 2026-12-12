<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Scoring extends Model
{
    protected $fillable = [
        'ikan_id',
        'juri_id',
        'kelas',
        'nilai_detail',
        'total_nilai',
        'total_point',
        'status',
        'submitted_to_grand',
        'edited_by_grand_juri',
        'grand_juri_id',
        'raw_head_penalty',
        'raw_face_penalty',
        'raw_body_penalty',
        'raw_finnage_penalty',
        'keterangan',
        'is_magang',
    ];

    protected $casts = [
        'nilai_detail'         => 'array',
        'edited_by_grand_juri' => 'boolean',
        'submitted_to_grand'   => 'boolean',
        'total_point'          => 'float',
        'raw_head_penalty'     => 'array',
        'raw_face_penalty'     => 'array',
        'raw_body_penalty'     => 'array',
        'raw_finnage_penalty'  => 'array',
        'is_magang'            => 'boolean',
    ];
    
    /* ═══════════════════════════════════════════
       ★ JURI MAGANG (Opsi A) — flag per baris nilai
       Baris nilai milik juri magang ditandai is_magang = true.

       Scope global di bawah membuat SEMUA query default
       MENGGECUALIKAN nilai magang. Dampaknya (tanpa mengubah
       kode lain sedikit pun):
       - Statistik admin / grand juri      → nilai resmi saja
       - Rata-rata & point ranking         → nilai resmi saja
       - Export Excel & Google Sheets sync → nilai resmi saja
       - Hasil untuk peserta & landing     → nilai resmi saja
       - editNilai Grand Juri selalu menarget baris resmi
       - Gate kunci nilai ("ada nilai")    → nilai resmi saja

       Untuk MEMBACA nilai magang secara sengaja (dashboard juri
       magang sendiri, badge MAGANG di detail), gunakan:
         Scoring::withMagang()->where(...)
       ═══════════════════════════════════════════ */

    protected static ?bool $magangColumnExists = null;

    protected static function magangColumnExists(): bool
    {
        if (static::$magangColumnExists === null) {
            try {
                // Aman bila file model dipasang sebelum migration dijalankan.
                static::$magangColumnExists = Schema::hasColumn((new static)->getTable(), 'is_magang');
            } catch (\Throwable $e) {
                static::$magangColumnExists = false;
            }
        }

        return static::$magangColumnExists;
    }

    protected static function booted(): void
    {
        static::addGlobalScope('excludeMagang', function (Builder $builder) {
            if (static::magangColumnExists()) {
                $builder->where('is_magang', false);
            }
        });
    }

    /**
     * ★ Satu-satunya pintu resmi untuk membaca/menulis baris nilai magang.
     * Contoh: Scoring::withMagang()->where('juri_id', auth()->id())->get();
     */
    public static function withMagang(): Builder
    {
        return static::query()->withoutGlobalScope('excludeMagang');
    }

    public function ikan()
    {
        return $this->belongsTo(Ikan::class);
    }

    public function juri()
    {
        return $this->belongsTo(User::class, 'juri_id');
    }

    public function grandJuri()
    {
        return $this->belongsTo(User::class, 'grand_juri_id');
    }
}