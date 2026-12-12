<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Scoring;
use App\Models\Ikan;
use App\Helpers\PointCalculator;
use App\Models\Nominasi;

class JuriController extends Controller
{
    public function getJuriData()
    {
        $juriId = auth()->id();

        $normalizeDefectArray = function ($value) {
            if (is_string($value)) {
                $value = [$value];
            }

            if (!is_array($value)) {
                return ['0'];
            }

            $items = collect($value)
                ->map(function ($v) {
                    $v = trim((string) $v);

                    // Normalisasi teks lama agar tampil & dihitung sebagai teks baru.
                    $v = preg_replace('/\s+Sempurna/u', '', $v) ?? $v;

                    return $v;
                })
                ->filter(fn ($v) => $v !== '')
                ->unique()
                ->values()
                ->toArray();

            if (empty($items)) {
                return ['0'];
            }

            if (in_array('0', $items, true) && count($items) > 1) {
                $items = array_values(array_filter($items, fn ($v) => $v !== '0'));
            }

            return empty($items) ? ['0'] : $items;
        };

        $mergeDefectRows = function ($rows) use ($normalizeDefectArray) {
            $keys = [
                'raw_head_penalty',
                'raw_face_penalty',
                'raw_body_penalty',
                'raw_finnage_penalty',
            ];

            $merged = [];

            foreach ($keys as $key) {
                $vals = [];

                foreach ($rows as $row) {
                    foreach ($normalizeDefectArray($row->{$key} ?? ['0']) as $v) {
                        if ($v && $v !== '0') {
                            $vals[$v] = true;
                        }
                    }
                }

                $merged[$key] = count($vals) ? array_values(array_keys($vals)) : ['0'];
            }

            return $merged;
        };

        // Ambil SEMUA tank yang sudah approved, baik dari admin, juri lain, maupun juri login.
        $approvedIkanIds = Nominasi::where('status', 'approved')
            ->pluck('ikan_id')
            ->unique()
            ->values()
            ->toArray();

        $availableTanks = Ikan::query()
            ->select([
                'id',
                'peserta_id',
                'nomor_tank',
                'kategori',
                'kelas',
                'nama_peserta',
                'detail_anggota',
                'jenis_keanggotaan',
                'is_locked',
            ])
            ->whereNotNull('nomor_tank')
            ->whereIn('id', $approvedIkanIds)
            ->orderByRaw('CAST(nomor_tank AS UNSIGNED) ASC')
            ->get();

        // ★ GATING PENUGASAN: hanya tampilkan tank pada kategori/kelas yang ditugaskan admin.
        //   Kelas penugasan null = seluruh kelas kategori tsb (atau kategori tanpa kelas).
        $myAssignments = \App\Models\JuriAssignment::where('juri_id', $juriId)->get(['kategori', 'kelas']);
        $availableTanks = $availableTanks->filter(function ($t) use ($myAssignments) {
            foreach ($myAssignments as $a) {
                if ($a->kategori !== $t->kategori) continue;
                if ($a->kelas === null || $a->kelas === '' || (string) $a->kelas === (string) $t->kelas) {
                    return true;
                }
            }
            return false;
        })->values();

        // ★ JURI MAGANG: withMagang() agar juri magang tetap melihat nilai miliknya sendiri.
        //   Untuk juri resmi tidak mengubah apa pun (barisnya bukan magang).
        $myScores = Scoring::withMagang()->where('juri_id', $juriId)
            ->whereIn('ikan_id', $approvedIkanIds)
            ->with('ikan', 'ikan.peserta')
            ->orderByDesc('created_at')
            ->get();

        $firstScoringIds = Scoring::select('ikan_id', \DB::raw('MIN(id) as first_id'))
            ->groupBy('ikan_id')
            ->pluck('first_id', 'ikan_id')
            ->toArray();

        $myScores->transform(function ($s) use ($firstScoringIds) {
            $s->is_first_scorer = isset($firstScoringIds[$s->ikan_id]) && $firstScoringIds[$s->ikan_id] == $s->id;
            return $s;
        });

        $myScoredTankIds = Scoring::withMagang()->where('juri_id', $juriId)
            ->whereIn('ikan_id', $approvedIkanIds)
            ->pluck('ikan_id')
            ->toArray();

        $allScored = [];
        foreach ($myScoredTankIds as $tankId) {
            $allScored[$tankId] = ['is_mine' => true];
        }

        $scoredCounts = Scoring::select('ikan_id', \DB::raw('COUNT(*) as total_juri'))
            ->whereIn('ikan_id', $approvedIkanIds)
            ->groupBy('ikan_id')
            ->pluck('total_juri', 'ikan_id')
            ->toArray();

        // Gabungkan defect dari SEMUA sumber untuk ikan yang sama, lalu union per ikan_id:
        //   1. Nominasi approved  → defect saat nominasi + tambahan admin + tambahan grand juri (review).
        //   2. Scoring tersimpan  → defect juri LAIN yang sudah menilai + hasil edit Grand Juri.
        $defectColumns = ['ikan_id', 'raw_head_penalty', 'raw_face_penalty', 'raw_body_penalty', 'raw_finnage_penalty'];

        $nominasiDefectRows = Nominasi::where('status', 'approved')
            ->whereIn('ikan_id', $approvedIkanIds)
            ->get($defectColumns);

        $scoringDefectRows = Scoring::whereIn('ikan_id', $approvedIkanIds)
            ->get($defectColumns);

        $nominationDefects = $nominasiDefectRows
            ->concat($scoringDefectRows)
            ->groupBy('ikan_id')
            ->map(function ($rows) use ($mergeDefectRows) {
                return $mergeDefectRows($rows);
            });

        return response()->json([
            'available_tanks'    => $availableTanks,
            'my_scores'          => $myScores,
            'all_scored'         => $allScored,
            'scored_counts'      => $scoredCounts,
            'nomination_defects' => $nominationDefects,
            'approved_ikan_ids'  => $approvedIkanIds,
            'random_fill_enabled' => (bool) (\DB::table('settings')->where('key', 'juri_random_fill_enabled')->value('value') === '1'),
        ]);
    }

    public function simpanNilai(Request $request)
    {
        // ★ CEGAH PENYIMPANAN JIKA PENILAIAN MASIH TERKUNCI OLEH ADMIN
        $scoringUnlocked = (bool) (\DB::table('settings')->where('key', 'scoring_unlocked')->value('value') ?? false);
        if (!$scoringUnlocked) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi penjurian masih TERKUNCI. Admin belum membuka akses penilaian.',
            ], 403);
        }

        $data       = $request->json()->all();
        $ikanId     = $data['ikan_id'] ?? null;
        $kelas      = $data['kelas'] ?? null;
        $allScores  = $data['all_scores'] ?? null;
        $defectData = $data['defect_data'] ?? null;
        
        if (!$ikanId || !$allScores) {
            return response()->json(['success' => false, 'message' => 'Data tidak lengkap.'], 422);
        }

        $ikan = Ikan::find($ikanId);
        if (!$ikan) {
            return response()->json(['success' => false, 'message' => 'Data ikan tidak ditemukan.'], 422);
        }

        $hasApprovedNominasi = Nominasi::where('ikan_id', $ikanId)
            ->where('status', 'approved')
            ->exists();

        if (!$hasApprovedNominasi) {
            return response()->json([
                'success' => false,
                'message' => 'Nominasi untuk tank ini sudah tidak aktif atau telah dihapus admin. Halaman akan diperbarui.',
                'nomination_removed' => true,
            ], 409);
        }

        // ★ GATING PENUGASAN: juri hanya boleh menilai kategori/kelas yang ditugaskan admin.
        $myAssignments = \App\Models\JuriAssignment::where('juri_id', auth()->id())->get(['kategori', 'kelas']);
        $bolehNilai = false;
        foreach ($myAssignments as $a) {
            if ($a->kategori !== $ikan->kategori) continue;
            if ($a->kelas === null || $a->kelas === '' || (string) $a->kelas === (string) $ikan->kelas) {
                $bolehNilai = true;
                break;
            }
        }
        if (!$bolehNilai) {
            return response()->json([
                'success' => false,
                'message' => 'Anda belum ditugaskan untuk menilai kategori/kelas tank ini. Hubungi admin.',
            ], 403);
        }

        $noKelasKategori = ['Bonsai', 'Jumbo'];
        $needKelas = !in_array($ikan->kategori, $noKelasKategori);

        if ($needKelas && !$kelas) {
            return response()->json(['success' => false, 'message' => 'Data tidak lengkap (Kelas wajib dipilih).'], 422);
        }

        if (is_string($allScores)) {
            $allScores = json_decode($allScores, true);
        }

        if (!is_array($allScores)) {
            return response()->json(['success' => false, 'message' => 'Format all_scores tidak valid.'], 422);
        }

        // ★ Paksa nilai 0 untuk komponen yang terkunci berdasarkan kategori (Keamanan Backend)
        $katNorm   = strtolower(str_replace(' ', '', (string) $ikan->kategori));
        $noMarking = in_array($katNorm, ['freemarking', 'goldenbase']);
        $noPearl   = $ikan->kategori === 'Klasik';

        if ($noMarking && isset($allScores['marking'])) {
            foreach ($allScores['marking'] as $k => $v) {
                if ($k !== 'defect') $allScores['marking'][$k] = 0;
            }
        }
        if ($noPearl && isset($allScores['pearl'])) {
            foreach ($allScores['pearl'] as $k => $v) {
                if ($k !== 'defect') $allScores['pearl'][$k] = 0;
            }
        }

        $totalNilai = 0;
        foreach ($allScores as $detailNilai) {
            if (is_array($detailNilai)) {
                foreach ($detailNilai as $key => $nilai) {
                    // ★ Skip field defect
                    if ($key === 'defect') continue;
                    $totalNilai += (int)$nilai;
                }
            }
        }

        // ★ JURI MAGANG: cek duplikat pakai withMagang() agar nilai magang sendiri terdeteksi.
        $myExisting = Scoring::withMagang()->where('ikan_id', $ikanId)
            ->where('juri_id', auth()->id())
            ->first();

        if ($myExisting) {
            return response()->json([
                'success' => false,
                'message' => 'ANDA SUDAH MENILAI peserta ini. Nilai Anda sudah tersimpan dan tidak dapat diubah.'
            ]);
        }
        
        $totalPoint = PointCalculator::hitungPoint($ikan->kategori, $allScores, $defectData);

        $scoringData = [
            'ikan_id'      => $ikanId,
            'juri_id'      => auth()->id(),
            'kelas'        => $kelas,
            'nilai_detail' => $allScores,
            'total_nilai'  => $totalNilai,
            'total_point'  => $totalPoint,
            'status'       => 'submitted'
        ];

        // ★ JURI MAGANG: tandai baris nilai sebagai magang (tidak dihitung di hasil resmi).
        //   Guard: field hanya disertakan bila kolom DB sudah ada → mencegah 500
        //   "Unknown column 'is_magang'" bila migration belum dijalankan.
        if (auth()->user()->role === 'juri_magang') {
            if (!Scoring::magangColumnExists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sistem belum siap menerima nilai Juri Magang (migrasi database belum dijalankan). Hubungi admin untuk menjalankan: php artisan migrate',
                ], 503);
            }
            $scoringData['is_magang'] = true;
        }

        // ★ SIMPAN DEFECT DATA JIKA ADA
        if ($defectData) {
            // Validasi dan gunakan hasil evaluasi dari backend
            $evaluated = PointCalculator::evaluateDefects($defectData);
            
            $scoringData['raw_head_penalty']    = $defectData['raw_head_penalty'] ?? ['0'];
            $scoringData['raw_face_penalty']    = $defectData['raw_face_penalty'] ?? ['0'];
            $scoringData['raw_body_penalty']    = $defectData['raw_body_penalty'] ?? ['0'];
            $scoringData['raw_finnage_penalty'] = $defectData['raw_finnage_penalty'] ?? ['0'];
            $scoringData['keterangan']          = $evaluated['keterangan'] ?? '';
        }

        Scoring::create($scoringData);

                // ★ AUTO-SYNC dijalankan SETELAH response dikirim ke browser.
        //   Outer try/catch melindungi bila terminating() sendiri error.
        //   Catch \Throwable agar Error/TypeError tidak bocor ke response.
        try {
            app()->terminating(function () {
                try {
                    $sync = app(\App\Services\SheetsSyncService::class);
                    if (!$sync->isReady()) return;
                    try { $sync->syncCnt();       } catch (\Throwable $e) { \Log::error('Async-sync CNT (simpan): '       . $e->getMessage()); }
                    try { $sync->syncHasilJuri(); } catch (\Throwable $e) { \Log::error('Async-sync HasilJuri (simpan): ' . $e->getMessage()); }
                    try { $sync->syncNilaiJuri(); } catch (\Throwable $e) { \Log::error('Async-sync NilaiJuri (simpan): ' . $e->getMessage()); }
                } catch (\Throwable $e) {
                    \Log::error('Async-sync outer (simpan): ' . $e->getMessage());
                }
            });
        } catch (\Throwable $e) {
            \Log::error('Gagal register terminating (simpan): ' . $e->getMessage());
        }

        return response()->json(['success' => true, 'message' => 'Nilai berhasil disimpan!']);
    }

    /* ═══════════════════════════════════════════
       REVISI — JURI EDIT NILAI YANG SUDAH TERSIMPAN/TERKIRIM
       - Hanya milik juri sendiri.
       - HARD BLOCK bila ikan sudah DIKUNCI Grand Juri (is_locked=true) → final.
       - Tetap menghormati gate sesi (scoring_unlocked), sama seperti simpanNilai.
       ═══════════════════════════════════════════ */
    public function updateNilai(Request $request)
    {
        $scoringUnlocked = (bool) (\DB::table('settings')->where('key', 'scoring_unlocked')->value('value') ?? false);
        if (!$scoringUnlocked) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi penjurian sedang TERKUNCI. Revisi hanya bisa saat sesi dibuka admin.',
            ], 403);
        }

        $data       = $request->json()->all();
        $scoringId  = $data['scoring_id'] ?? null;
        $allScores  = $data['all_scores'] ?? null;
        $defectData = $data['defect_data'] ?? null;

        if (!$scoringId || !$allScores) {
            return response()->json(['success' => false, 'message' => 'Data tidak lengkap.'], 422);
        }

        // ★ JURI MAGANG: withMagang() agar juri magang bisa merevisi nilai miliknya sendiri.
        $scoring = Scoring::withMagang()->where('id', $scoringId)
            ->where('juri_id', auth()->id())
            ->with('ikan')
            ->first();

        if (!$scoring) {
            return response()->json(['success' => false, 'message' => 'Data penilaian tidak ditemukan atau bukan milik Anda.'], 404);
        }

        $ikan = $scoring->ikan;
        if (!$ikan) {
            return response()->json(['success' => false, 'message' => 'Data ikan tidak ditemukan.'], 422);
        }

        // ★ HARD RULE: sudah dikunci Grand Juri = FINAL, tidak boleh direvisi.
        if ((bool) $ikan->is_locked) {
            return response()->json([
                'success' => false,
                'message' => 'Nilai tank ini sudah DIKUNCI (FINAL) oleh Grand Juri dan tidak dapat direvisi.',
            ], 423);
        }

        // ★ GATING PENUGASAN (sama seperti simpanNilai)
        $myAssignments = \App\Models\JuriAssignment::where('juri_id', auth()->id())->get(['kategori', 'kelas']);
        $bolehNilai = false;
        foreach ($myAssignments as $a) {
            if ($a->kategori !== $ikan->kategori) continue;
            if ($a->kelas === null || $a->kelas === '' || (string) $a->kelas === (string) $ikan->kelas) {
                $bolehNilai = true; break;
            }
        }
        if (!$bolehNilai) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak ditugaskan pada kategori/kelas tank ini.',
            ], 403);
        }

        if (is_string($allScores)) $allScores = json_decode($allScores, true);
        if (!is_array($allScores)) {
            return response()->json(['success' => false, 'message' => 'Format all_scores tidak valid.'], 422);
        }

        // ★ Paksa 0 untuk komponen terkunci per kategori (keamanan backend)
        $katNorm   = strtolower(str_replace(' ', '', (string) $ikan->kategori));
        $noMarking = in_array($katNorm, ['freemarking', 'goldenbase']);
        $noPearl   = $ikan->kategori === 'Klasik';
        if ($noMarking && isset($allScores['marking'])) {
            foreach ($allScores['marking'] as $k => $v) { if ($k !== 'defect') $allScores['marking'][$k] = 0; }
        }
        if ($noPearl && isset($allScores['pearl'])) {
            foreach ($allScores['pearl'] as $k => $v) { if ($k !== 'defect') $allScores['pearl'][$k] = 0; }
        }

        $totalNilai = 0;
        foreach ($allScores as $detailNilai) {
            if (is_array($detailNilai)) {
                foreach ($detailNilai as $key => $nilai) {
                    if ($key === 'defect') continue;
                    $totalNilai += (int) $nilai;
                }
            }
        }

        $totalPoint = PointCalculator::hitungPoint($ikan->kategori, $allScores, $defectData);

        $scoring->nilai_detail = $allScores;
        $scoring->total_nilai  = $totalNilai;
        $scoring->total_point  = $totalPoint;

        if ($defectData) {
            $evaluated = PointCalculator::evaluateDefects($defectData);
            $scoring->raw_head_penalty    = $defectData['raw_head_penalty']    ?? ['0'];
            $scoring->raw_face_penalty    = $defectData['raw_face_penalty']    ?? ['0'];
            $scoring->raw_body_penalty    = $defectData['raw_body_penalty']    ?? ['0'];
            $scoring->raw_finnage_penalty = $defectData['raw_finnage_penalty'] ?? ['0'];
            $scoring->keterangan          = $evaluated['keterangan'] ?? '';
        }

        $scoring->save();

        // ★ Sync sheets setelah response (pola sama seperti simpanNilai)
        try {
            app()->terminating(function () {
                try {
                    $sync = app(\App\Services\SheetsSyncService::class);
                    if (!$sync->isReady()) return;
                    try { $sync->syncCnt();       } catch (\Throwable $e) { \Log::error('Async-sync CNT (revisi): '       . $e->getMessage()); }
                    try { $sync->syncHasilJuri(); } catch (\Throwable $e) { \Log::error('Async-sync HasilJuri (revisi): ' . $e->getMessage()); }
                    try { $sync->syncNilaiJuri(); } catch (\Throwable $e) { \Log::error('Async-sync NilaiJuri (revisi): ' . $e->getMessage()); }
                } catch (\Throwable $e) {
                    \Log::error('Async-sync outer (revisi): ' . $e->getMessage());
                }
            });
        } catch (\Throwable $e) {
            \Log::error('Gagal register terminating (revisi): ' . $e->getMessage());
        }

        return response()->json(['success' => true, 'message' => 'Revisi nilai berhasil disimpan.']);
    }

    public function kirimKeGrandJuri(Request $request)
    {
        $scoringId = $request->json('scoring_id');

        if (!$scoringId) {
            return response()->json(['success' => false, 'message' => 'Scoring ID wajib dikirim.'], 422);
        }

        // ★ JURI MAGANG: withMagang() agar juri magang bisa mengirim nilai miliknya sendiri.
        $scoring = Scoring::withMagang()->where('id', $scoringId)
            ->where('juri_id', auth()->id())
            ->first();

        if (!$scoring) {
            return response()->json(['success' => false, 'message' => 'Data penilaian tidak ditemukan.'], 404);
        }

        if ($scoring->submitted_to_grand) {
            return response()->json(['success' => false, 'message' => 'Nilai ini sudah pernah dikirim ke Grand Juri.']);
        }

        $hasApprovedNominasi = Nominasi::where('ikan_id', $scoring->ikan_id)
            ->where('status', 'approved')
            ->exists();

        if (!$hasApprovedNominasi) {
            return response()->json([
                'success' => false,
                'message' => 'Nominasi untuk tank ini sudah tidak aktif atau telah dihapus admin. Nilai tidak dapat dikirim ke Grand Juri.',
                'nomination_removed' => true,
            ], 409);
        }

        $scoring->update(['submitted_to_grand' => true]);

        // ★ AUTO-SYNC dijalankan SETELAH response dikirim ke browser
        try {
            app()->terminating(function () {
                try {
                    $sync = app(\App\Services\SheetsSyncService::class);
                    if (!$sync->isReady()) return;
                    try { $sync->syncCnt();       } catch (\Throwable $e) { \Log::error('Async-sync CNT (kirim): '       . $e->getMessage()); }
                    try { $sync->syncHasilJuri(); } catch (\Throwable $e) { \Log::error('Async-sync HasilJuri (kirim): ' . $e->getMessage()); }
                    try { $sync->syncNilaiJuri(); } catch (\Throwable $e) { \Log::error('Async-sync NilaiJuri (kirim): ' . $e->getMessage()); }
                } catch (\Throwable $e) {
                    \Log::error('Async-sync outer (kirim): ' . $e->getMessage());
                }
            });
        } catch (\Throwable $e) {
            \Log::error('Gagal register terminating (kirim): ' . $e->getMessage());
        }

        return response()->json(['success' => true, 'message' => 'Nilai berhasil dikirim ke Grand Juri.']);
    }

        /* ═══════════════════════════════════════════
       NOMINASI — CEK STATUS
       ═══════════════════════════════════════════ */
    public function getNominasiStatus()
    {
        $nominations = Nominasi::where('juri_id', auth()->id())
            ->with('ikan.peserta')
            ->orderByDesc('created_at')
            ->get();

        $globalApprovedIds = Nominasi::where('status', 'approved')
            ->pluck('ikan_id')
            ->unique()
            ->values()
            ->toArray();

        $hasJuriAssignment = \App\Models\JuriAssignment::where('juri_id', auth()->id())->exists();
        $globalUnlocked    = (bool) (\DB::table('settings')->where('key', 'scoring_unlocked')->value('value') ?? false);
        $fotoPageUnlocked  = \DB::table('settings')->where('key', 'foto_page_unlocked')->value('value') === '1';
        $randomFillEnabled = \DB::table('settings')->where('key', 'juri_random_fill_enabled')->value('value') === '1';
        // Boleh menilai hanya jika sesi dibuka admin DAN juri sudah ditugaskan.
        $scoringUnlocked   = $globalUnlocked && $hasJuriAssignment;
        // Sesi sudah dibuka admin, tapi juri ini belum diatur kategori/kelasnya.
        $assignmentPending = $globalUnlocked && !$hasJuriAssignment;

        if ($nominations->isEmpty()) {
            return response()->json([
                'status'             => count($globalApprovedIds) > 0 ? 'approved' : 'none',
                'scoring_unlocked'   => $scoringUnlocked,
                'foto_page_unlocked' => $fotoPageUnlocked,
                'random_fill_enabled' => $randomFillEnabled,
                'assignment_pending' => $assignmentPending,
                'nominations'        => [],
                'approved_ikan_ids'  => $globalApprovedIds,
            ]);
        }

        $hasPending  = $nominations->contains('status', 'pending');
        $hasApproved = $nominations->contains('status', 'approved');
        $hasRejected = $nominations->contains('status', 'rejected');

        // Prioritas status milik juri login:
        // pending → approved → rejected.
        // Approved global hanya dipakai kalau juri login belum punya status sendiri.
        if ($hasPending) {
            $status = 'pending';
        } elseif ($hasApproved) {
            $status = 'approved';
        } elseif ($hasRejected) {
            $status = 'none';
        } elseif (count($globalApprovedIds) > 0) {
            $status = 'approved';
        } else {
            $status = 'none';
        }

        $approvedIds = $globalApprovedIds;

        // ★ $scoringUnlocked & $assignmentPending sudah dihitung di atas.

        return response()->json([
            'status'             => $status,
            'scoring_unlocked'   => $scoringUnlocked,
            'foto_page_unlocked' => $fotoPageUnlocked,
            'random_fill_enabled' => $randomFillEnabled,
            'assignment_pending' => $assignmentPending,
            'nominations'        => $nominations->map(function ($n) {
                return [
                    'id'            => $n->id,
                    'ikan_id'       => $n->ikan_id,
                    'nomor_tank'    => $n->ikan->nomor_tank ?? null,
                    'kategori'      => $n->ikan->kategori ?? null,
                    'kelas'         => $n->ikan->kelas ?? null,
                    'nama_peserta'  => $n->ikan->nama_peserta ?? 'Unknown',
                    'status'        => $n->status,
                    'catatan'       => $n->catatan,
                    'reviewed_at'   => $n->reviewed_at?->toISOString(),
                    // ★ Defect data untuk pre-fill saat kembali ke nominasi
                    'raw_head_penalty'    => $n->raw_head_penalty ?? ['0'],
                    'raw_face_penalty'    => $n->raw_face_penalty ?? ['0'],
                    'raw_body_penalty'    => $n->raw_body_penalty ?? ['0'],
                    'raw_finnage_penalty' => $n->raw_finnage_penalty ?? ['0'],
                ];
            }),
            'approved_ikan_ids' => $approvedIds,
        ]);
    }

    /* ═══════════════════════════════════════════
       NOMINASI — KIRIM
       ═══════════════════════════════════════════ */
    public function submitNominasi(Request $request)
    {
        $ikanIds = $request->json('ikan_ids');

        if (!is_array($ikanIds) || count($ikanIds) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih minimal 1 tank untuk dinominasikan.',
            ], 422);
        }

        $ikanIds = collect($ikanIds)
            ->map(fn($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $ikans = Ikan::whereIn('id', $ikanIds)
            ->whereNotNull('nomor_tank')
            ->pluck('id')
            ->toArray();

        if (count($ikans) !== count($ikanIds)) {
            return response()->json([
                'success' => false,
                'message' => 'Beberapa tank tidak ditemukan atau belum memiliki nomor tank.',
            ], 422);
        }

        $juriId  = auth()->id();
        $defects = $request->json('defects') ?? [];

        $createdOrUpdated = 0;
        $skippedApproved  = 0;

        \DB::transaction(function () use ($ikanIds, $juriId, $defects, &$createdOrUpdated, &$skippedApproved) {
            // Tank pending yang tidak ikut submission baru dianggap dibatalkan.
            Nominasi::where('juri_id', $juriId)
                ->where('status', 'pending')
                ->whereNotIn('ikan_id', $ikanIds)
                ->delete();

            foreach ($ikanIds as $ikanId) {

            // Approved milik admin/juri lain tetap boleh dikirim sebagai pending oleh juri ini.
            $alreadyApproved = Nominasi::where('juri_id', $juriId)
                ->where('ikan_id', $ikanId)
                ->where('status', 'approved')
                ->exists();

                if ($alreadyApproved) {
                    $skippedApproved++;
                    continue;
                }

                $payload = [
                    'juri_id' => $juriId,
                    'ikan_id' => $ikanId,
                    'status'  => 'pending',
                ];

                $d = $defects[$ikanId] ?? $defects[(string) $ikanId] ?? null;

                if (is_array($d)) {
                    $payload['raw_head_penalty']    = $d['raw_head_penalty']    ?? ['0'];
                    $payload['raw_face_penalty']    = $d['raw_face_penalty']    ?? ['0'];
                    $payload['raw_body_penalty']    = $d['raw_body_penalty']    ?? ['0'];
                    $payload['raw_finnage_penalty'] = $d['raw_finnage_penalty'] ?? ['0'];
                }

                // Hapus pending/rejected lama milik juri ini untuk ikan yang sama,
                // lalu buat pending baru. Approved tidak disentuh.
                Nominasi::where('juri_id', $juriId)
                    ->where('ikan_id', $ikanId)
                    ->whereIn('status', ['pending', 'rejected'])
                    ->delete();

                Nominasi::create($payload);
                $createdOrUpdated++;
            }
        });

        // Sync spreadsheet setelah response agar tombol kirim tidak lama.
        try {
            app()->terminating(function () {
                try {
                    $sync = app(\App\Services\SheetsSyncService::class);
                    if (!$sync->isReady()) return;

                    try { $sync->syncSemuaNominasi(); } catch (\Throwable $e) { \Log::error('Async-sync SemuaNominasi submit nominasi: ' . $e->getMessage()); }
                    try { $sync->syncSemuaPilNom(); } catch (\Throwable $e) { \Log::error('Async-sync SemuaPilNom submit nominasi: ' . $e->getMessage()); }
                    try { $sync->syncHasilNominasi(); } catch (\Throwable $e) { \Log::error('Async-sync HasilNominasi submit nominasi: ' . $e->getMessage()); }
                } catch (\Throwable $e) {
                    \Log::error('Async-sync outer submit nominasi: ' . $e->getMessage());
                }
            });
        } catch (\Throwable $e) {
            \Log::error('Gagal register async submit nominasi: ' . $e->getMessage());
        }

        $msg = $createdOrUpdated . ' nominasi berhasil dikirim dan menunggu review Grand Juri.';
        if ($skippedApproved > 0) {
            $msg .= ' ' . $skippedApproved . ' tank yang sudah approved dilewati.';
        }

        return response()->json([
            'success' => true,
            'message' => $msg,
            'count'   => $createdOrUpdated,
            'skipped_approved' => $skippedApproved,
        ]);
    }

    public function getTanksForNominasi()
    {
        $juriId = auth()->id();

        // Pending milik juri ini harus tetap muncul dan otomatis terpilih di frontend.
        $pendingNominations = Nominasi::where('juri_id', $juriId)
            ->where('status', 'pending')
            ->get();

        $pendingIkanIds = $pendingNominations
            ->pluck('ikan_id')
            ->unique()
            ->values()
            ->toArray();

        // Approved/rejected milik juri ini tidak perlu muncul lagi di pilihan nominasi.
        // Pending jangan di-exclude, karena harus tampil paling atas.
        $excludedIkanIds = Nominasi::where('juri_id', $juriId)
            ->whereIn('status', ['approved', 'rejected'])
            ->pluck('ikan_id')
            ->unique()
            ->values()
            ->toArray();

        $pendingSet = array_flip($pendingIkanIds);

        $query = Ikan::query()
            ->select([
                'id',
                'nomor_tank',
                'kategori',
                'kelas',
                'nama_peserta',
                'detail_anggota',
            ])
            ->whereNotNull('nomor_tank');

        if (!empty($excludedIkanIds)) {
            $query->whereNotIn('id', $excludedIkanIds);
        }

        // PENTING:
        // Jangan pakai orderByRaw('0') saat tidak ada pending.
        // MySQL akan membaca "0" sebagai nama kolom dan menyebabkan error.
        if (!empty($pendingIkanIds)) {
            $safePendingIds = implode(',', array_map('intval', $pendingIkanIds));

            $query->orderByRaw("CASE WHEN id IN ($safePendingIds) THEN 0 ELSE 1 END");
        }

        $tanks = $query
            ->orderByRaw('CAST(nomor_tank AS UNSIGNED) ASC')
            ->get()
            ->map(function ($ikan) use ($pendingSet) {
                return [
                    'id'             => $ikan->id,
                    'nomor_tank'     => $ikan->nomor_tank,
                    'kategori'       => $ikan->kategori,
                    'kelas'          => $ikan->kelas,
                    'nama_peserta'   => $ikan->nama_peserta ?? 'Unknown',
                    'detail_anggota' => $ikan->detail_anggota ?? '—',
                    'is_pending'     => isset($pendingSet[$ikan->id]),
                ];
            })
            ->values();

        $pendingDefects = [];

        foreach ($pendingNominations as $n) {
            $pendingDefects[$n->ikan_id] = [
                'raw_head_penalty'    => $n->raw_head_penalty    ?? ['0'],
                'raw_face_penalty'    => $n->raw_face_penalty    ?? ['0'],
                'raw_body_penalty'    => $n->raw_body_penalty    ?? ['0'],
                'raw_finnage_penalty' => $n->raw_finnage_penalty ?? ['0'],
            ];
        }

        $kategoris = $tanks
            ->pluck('kategori')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $kelass = $tanks
            ->pluck('kelas')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return response()->json([
            'tanks'            => $tanks,
            'kategoris'        => $kategoris,
            'kelass'           => $kelass,
            'pending_ikan_ids' => $pendingIkanIds,
            'pending_defects'  => $pendingDefects,
            'server_time'      => now()->toDateTimeString(),
        ]);
    }

    /* ═══════════════════════════════════════════
       FOTO IKAN — dikelola juri
       - List = ikan yang SUDAH APPROVED (di-ACC admin/grand juri).
       - Juri upload bila: belum ada foto, ATAU admin minta upload ulang.
       - Setelah foto terkirim → juri TERKUNCI (hanya admin yang ubah).
       ═══════════════════════════════════════════ */
    private function ikanSudahApproved($ikanId): bool
    {
        return Nominasi::where('ikan_id', $ikanId)->where('status', 'approved')->exists();
    }

    private function juriBolehUpload(Ikan $ikan): bool
    {
        if (!$this->fotoPageUnlocked()) return false;        // ★ master gate: halaman foto dibuka admin
        if (!$this->ikanSudahApproved($ikan->id)) return false;
        if (!$ikan->fotos()->exists()) return true;          // belum ada foto → boleh

        // ★ Per-ikan: admin minta upload ulang untuk tank ini (mekanisme lama, tetap ada)
        if ((bool) $ikan->foto_reupload_requested) return true;

        // ★ Global: admin membuka "Izin Ganti Foto" untuk juri ini (atau semua juri)
        return $this->globalReplaceAllowedForCurrentJuri();
    }

    private function fotoPageUnlocked(): bool
    {
        return \DB::table('settings')->where('key', 'foto_page_unlocked')->value('value') === '1';
    }

    private function globalReplaceAllowedForCurrentJuri(): bool
    {
        $allowed = \DB::table('settings')->where('key', 'foto_replace_allowed')->value('value') === '1';
        if (!$allowed) return false;

        $raw = \DB::table('settings')->where('key', 'foto_replace_juri_target')->value('value') ?: 'all';
        if ($raw === 'all' || $raw === '') return true;

        $ids = json_decode($raw, true);
        if (!is_array($ids)) { $ids = [$raw]; } // kompat: dulu tersimpan single-id
        return in_array((int) auth()->id(), array_map('intval', $ids), true);
    }

    public function getFotoTanks()
    {
        $pageUnlocked = $this->fotoPageUnlocked(); // ★ master gate
        $approvedIds = Nominasi::where('status', 'approved')
            ->pluck('ikan_id')->unique()->values()->toArray();

        $tanks = Ikan::query()
            ->select(['id', 'nomor_tank', 'kategori', 'kelas', 'nama_peserta', 'detail_anggota', 'foto_reupload_requested'])
            ->whereIn('id', $approvedIds)
            ->whereNotNull('nomor_tank')
            ->withCount('fotos')
            ->orderByRaw('CAST(nomor_tank AS UNSIGNED) ASC')
            ->get()
            ->map(function ($t) use ($pageUnlocked) {
                $hasFoto  = (int) $t->fotos_count > 0;
                $reupload = (bool) $t->foto_reupload_requested;
                return [
                    'id'                 => $t->id,
                    'nomor_tank'         => $t->nomor_tank,
                    'kategori'           => $t->kategori,
                    'kelas'              => $t->kelas,
                    'nama_peserta'       => $t->nama_peserta ?? '-',
                    'detail_anggota'     => $t->detail_anggota ?? '-',
                    'foto_count'         => (int) $t->fotos_count,
                    'reupload_requested' => $reupload,
                    'can_upload'         => $pageUnlocked && (!$hasFoto || $reupload),
                ];
            })->values();

        return response()->json(['success' => true, 'tanks' => $tanks, 'foto_page_unlocked' => $pageUnlocked]);
    }

    public function getIkanFoto($id)
    {
        $ikan = Ikan::with('fotos')->find($id);
        if (!$ikan) {
            return response()->json(['success' => false, 'message' => 'Ikan tidak ditemukan.'], 404);
        }
        if (!$this->ikanSudahApproved($ikan->id)) {
            return response()->json(['success' => false, 'message' => 'Ikan ini belum disetujui (approved).'], 403);
        }

        $maxBytes    = 3 * 1024 * 1024;
        $usedBytes   = (int) $ikan->fotos->sum('size');
        $bolehUpload = $this->juriBolehUpload($ikan);
        $count       = $ikan->fotos->count();

        $fotos = $ikan->fotos->map(function ($f) {
            return [
                'id'   => $f->id,
                'url'  => route('foto.ikan', ['foto' => $f->id]) . '?v=' . ($f->updated_at ? $f->updated_at->timestamp : time()),
                'size' => (int) $f->size,
                'role' => $f->uploaded_role ?: 'lama',
            ];
        })->values();

        return response()->json([
            'success'            => true,
            'fotos'              => $fotos,
            'count'              => $count,
            'used_bytes'         => $usedBytes,
            'max_bytes'          => $maxBytes,
            'remaining_bytes'    => max(0, $maxBytes - $usedBytes),
            'can_upload'         => $bolehUpload && $usedBytes < $maxBytes,
            'reupload_requested' => (bool) $ikan->foto_reupload_requested,
            'locked'             => (!$bolehUpload && $count > 0), // sudah dikirim → terkunci utk juri
            'foto_page_unlocked' => $this->fotoPageUnlocked(),
            'nama'               => $ikan->nama_peserta,
            'kategori'           => $ikan->kategori,
            'nomor_tank'         => $ikan->nomor_tank,
        ]);
    }

    public function uploadFoto(Request $request)
    {
        $request->validate([
            'ikan_id' => 'required|exists:ikans,id',
            'foto'    => 'required|image|mimes:jpeg,jpg,png|max:3072',
        ], [
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG atau PNG.',
            'foto.max'   => 'Ukuran foto maksimal 3MB.',
        ]);

        $ikan = Ikan::with('fotos')->find($request->ikan_id);
        if (!$ikan) {
            return response()->json(['success' => false, 'message' => 'Ikan tidak ditemukan.'], 404);
        }
        if (!$this->ikanSudahApproved($ikan->id)) {
            return response()->json(['success' => false, 'message' => 'Ikan ini belum disetujui (approved).'], 403);
        }
        if (!$this->fotoPageUnlocked()) {
            return response()->json(['success' => false, 'message' => 'Halaman Foto Ikan sedang DIKUNCI oleh admin.'], 423);
        }
        if (!$this->juriBolehUpload($ikan)) {
            return response()->json([
                'success' => false,
                'message' => 'Foto sudah dikirim. Hanya admin yang dapat mengganti/menghapus. Tunggu admin meminta upload ulang.',
            ], 423);
        }

        $maxBytes  = 3 * 1024 * 1024;
        $usedBytes = (int) $ikan->fotos->sum('size');

        if ($usedBytes >= $maxBytes) {
            return response()->json(['success' => false, 'message' => 'Batas total 3MB foto untuk tank ini sudah tercapai.'], 422);
        }

        [$path, $size] = $this->simpanFotoBaruJuri($ikan, $request->file('foto'));

        if (($usedBytes + $size) > $maxBytes) {
            \Storage::disk('public')->delete($path);
            $sisaKb = round(($maxBytes - $usedBytes) / 1024);
            return response()->json([
                'success' => false,
                'message' => 'Foto melebihi sisa kuota. Sisa kuota ± ' . $sisaKb . ' KB.',
            ], 422);
        }

        $foto = $ikan->fotos()->create([
            'path'          => $path,
            'size'          => $size,
            'uploaded_by'   => auth()->id(),
            'uploaded_role' => 'juri',
        ]);

        // Permintaan upload ulang sudah dipenuhi → matikan flag, juri terkunci lagi.
        if ($ikan->foto_reupload_requested) {
            $ikan->foto_reupload_requested = false;
            $ikan->save();
        }

        $usedAfter = $usedBytes + $size;

        return response()->json([
            'success'         => true,
            'message'         => 'Foto berhasil disimpan.',
            'foto'            => [
                'id'   => $foto->id,
                'url'  => route('foto.ikan', ['foto' => $foto->id]) . '?v=' . time(),
                'size' => $size,
                'role' => 'juri',
            ],
            'used_bytes'      => $usedAfter,
            'max_bytes'       => $maxBytes,
            'remaining_bytes' => max(0, $maxBytes - $usedAfter),
            'can_upload'      => $this->juriBolehUpload($ikan) && $usedAfter < $maxBytes, // ★ tetap terbuka bila izin global aktif
        ]);
    }

    private function simpanFotoBaruJuri(Ikan $ikan, $file): array
    {
        $ext  = strtolower($file->getClientOriginalExtension()) === 'png' ? 'png' : 'jpg';
        $name = 'ikan_' . $ikan->id . '_' . uniqid() . '.' . $ext;
        $relativePath = 'ikan-foto/' . $name;

        $stored = false;
        try {
            if (function_exists('imagecreatefromstring')) {
                $img = @imagecreatefromstring(file_get_contents($file->getRealPath()));
                if ($img !== false) {
                    $maxDim = 1600;
                    $w = imagesx($img); $h = imagesy($img);
                    $scale = min(1, $maxDim / max($w, $h));
                    if ($scale < 1) {
                        $nw = (int) round($w * $scale); $nh = (int) round($h * $scale);
                        $resized = imagecreatetruecolor($nw, $nh);
                        if ($ext === 'png') { imagealphablending($resized, false); imagesavealpha($resized, true); }
                        imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                        imagedestroy($img); $img = $resized;
                    }
                    ob_start();
                    if ($ext === 'png') { imagepng($img, null, 6); } else { imagejpeg($img, null, 80); }
                    $binary = ob_get_clean();
                    imagedestroy($img);
                    \Storage::disk('public')->put($relativePath, $binary);
                    $stored = true;
                }
            }
        } catch (\Throwable $e) { $stored = false; }

        if (!$stored) { $file->storeAs('ikan-foto', $name, 'public'); }

        $size = (int) \Storage::disk('public')->size($relativePath);
        return [$relativePath, $size];
    }

    /* ═══════════════════════════════════════════
       NOMINASI — CANCEL (juri batalkan nominasi pending)
       ═══════════════════════════════════════════ */
    public function cancelNominasi(Request $request)
    {
        $nominasiId = $request->json('nominasi_id');

        if (!$nominasiId) {
            return response()->json(['success' => false, 'message' => 'Nominasi ID wajib dikirim.'], 422);
        }

        $nominasi = Nominasi::where('id', $nominasiId)
            ->where('juri_id', auth()->id())
            ->first();

        if (!$nominasi) {
            return response()->json([
                'success' => false,
                'message' => 'Nominasi tidak ditemukan atau bukan milik Anda.',
            ], 404);
        }

        if ($nominasi->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya nominasi yang masih PENDING yang dapat dibatalkan. Status saat ini: ' . strtoupper($nominasi->status),
            ], 422);
        }

        $nomorTank = $nominasi->ikan->nomor_tank ?? '?';
        $nominasi->delete();

        // ★ Sync ke Google Sheets di background (kalau sync service tersedia)
        try {
            dispatch(function () {
                try {
                    $sync = app(\App\Services\SheetsSyncService::class);
                    if (!$sync->isReady()) return;
                    try { $sync->syncSemuaNominasi(); } catch (\Throwable $e) { \Log::error('Async-sync SemuaNominasi (cancel): ' . $e->getMessage()); }
                    try { $sync->syncSemuaPilNom();   } catch (\Throwable $e) { \Log::error('Async-sync SemuaPilNom (cancel): '   . $e->getMessage()); }
                } catch (\Throwable $e) {
                    \Log::error('Async-sync outer (cancel nominasi): ' . $e->getMessage());
                }
            })->afterResponse();
        } catch (\Throwable $e) {
            \Log::error('Gagal register dispatch (cancel nominasi): ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Nominasi Tank ' . $nomorTank . ' berhasil dibatalkan.',
        ]);
    }

    /* ═══════════════════════════════════════════
       POINT RANKING (READ-ONLY untuk Juri)
       Memakai ulang logika Grand Juri agar 100% konsisten,
       lalu MEMBUANG nama_peserta & detail_anggota (anonim).
       ═══════════════════════════════════════════ */
    public function getPointRanking(Request $request)
    {
        $resp   = app(\App\Http\Controllers\GrandJuriController::class)->getPointRanking($request);
        $groups = json_decode($resp->getContent(), true);
        if (!is_array($groups)) $groups = [];

        foreach ($groups as &$g) {
            if (!isset($g['data']) || !is_array($g['data'])) continue;
            foreach ($g['data'] as &$item) {
                unset($item['nama_peserta'], $item['detail_anggota']);
            }
            unset($item);
        }
        unset($g);

        return response()->json($groups);
    }
}