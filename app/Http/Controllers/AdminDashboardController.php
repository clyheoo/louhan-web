<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use App\Models\Scoring;
use App\Models\Peserta;
use App\Models\Ikan;
use App\Models\User;
use App\Models\Nominasi;
use App\Helpers\PointCalculator;
use App\Models\ScoringPointConfig;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\AdminExport;
use App\Imports\GenericImport;
use App\Exports\ArrayExport;
use App\Services\SheetsSyncService; 
use App\Jobs\GenerateAdminExport;

class AdminDashboardController extends Controller
{
    protected $sheetsSync;

    public function __construct(SheetsSyncService $sheetsSync)
    {
        $this->sheetsSync = $sheetsSync;
    }

    private function getRegistrationLimit(string $key, int $default): int
    {
        $value = \DB::table('settings')->where('key', $key)->value('value');
        $limit = (int) ($value ?? $default);

        return max(1, $limit);
    }

    private function setRegistrationLimit(string $key, int $limit): void
    {
        \DB::table('settings')->updateOrInsert(
            ['key' => $key],
            ['value' => (string) max(1, $limit), 'updated_at' => now()]
        );
    }

    private function isFeatureEnabled(string $key): bool
    {
        $val = \DB::table('settings')->where('key', $key)->value('value');
        // Default AKTIF bila belum pernah diset (menjaga perilaku lama).
        return ($val === null) ? true : ($val === '1');
    }

    private function normalizeNominasiDefectArray($value): array
    {
        if (is_string($value)) {
            $value = [$value];
        }

        if (!is_array($value)) {
            return ['0'];
        }

        $items = collect($value)
            ->map(function ($v) {
                $v = trim((string) $v);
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
    }

    private function normalizeNominasiDefectPayload($defects): array
    {
        if (!is_array($defects)) {
            $defects = [];
        }

        return [
            'raw_head_penalty'    => $this->normalizeNominasiDefectArray($defects['raw_head_penalty'] ?? ['0']),
            'raw_face_penalty'    => $this->normalizeNominasiDefectArray($defects['raw_face_penalty'] ?? ['0']),
            'raw_body_penalty'    => $this->normalizeNominasiDefectArray($defects['raw_body_penalty'] ?? ['0']),
            'raw_finnage_penalty' => $this->normalizeNominasiDefectArray($defects['raw_finnage_penalty'] ?? ['0']),
        ];
    }

    public function index()
    {
        return view('dashboard.admin', ['user' => auth()->user()->fresh()]);
    }

    public function registerPesertaIkan(Request $request)
    {
        $noKelasKategori = \App\Helpers\Taxonomy::noKelasNames();

        $rules = [
            'user_id'           => 'required|exists:users,id',
            'nama_peserta'      => 'required|string|max:255',
            'kategori'          => 'required|string|max:255',
            'jenis_keanggotaan' => 'required|in:perorangan,team',
            'detail_anggota'    => 'required|string|max:255',
        ];

        if (in_array($request->kategori, $noKelasKategori)) {
            $rules['kelas'] = 'nullable';
        } else {
            $rules['kelas'] = 'required|string|max:10';
        }

        $request->validate($rules);

        $user = User::find($request->user_id);

        $peserta = Peserta::firstOrCreate(
            ['user_id' => $request->user_id],
            [
                'nama_peserta'      => $user->name,
                'jenis_keanggotaan' => 'perorangan',
                'detail_anggota'    => '-',
            ]
        );

        // Admin bisa mengedit jenis keanggotaan dan detail
        $peserta->jenis_keanggotaan = $request->jenis_keanggotaan;
        $peserta->detail_anggota = $request->detail_anggota;
        $peserta->save();

        $kelas = in_array($request->kategori, $noKelasKategori) ? null : $request->kelas;

        $ikan = Ikan::create([
            'peserta_id'   => $peserta->id,
            'nama_peserta' => $peserta->nama_peserta,
            'detail_anggota' => $peserta->detail_anggota,
            'jenis_keanggotaan' => $peserta->jenis_keanggotaan, // ★ SNAPSHOT
            'kategori'     => $request->kategori,
            'kelas'        => $kelas,
            'dibuat_oleh'  => 'admin',
        ]);

                // ★ AUTO-SYNC KE GOOGLE SHEETS
        try {
            if ($this->sheetsSync->isReady()) {
                $this->sheetsSync->syncSemuaPeserta();
            }
        } catch (\Exception $e) {
            \Log::warning('Sheets sync gagal: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Ikan berhasil didaftarkan untuk <strong>' . $user->name . '</strong>.',
        ]);
    }

    private function cleanExcelDisplayValue($value, $emptyValue = '')
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '') {
            return $emptyValue;
        }

        $looksLikeExcelFormula =
            substr($value, 0, 1) === '=' ||
            stripos($value, '__xludf') !== false ||
            stripos($value, 'DUMMYFUNCTION') !== false ||
            stripos($value, 'COMPUTED_VALUE') !== false;

        if (!$looksLikeExcelFormula) {
            return $value;
        }

        // Contoh:
        // =IFERROR(__xludf.DUMMYFUNCTION("""COMPUTED_VALUE"""),"Adi")
        // akan ditampilkan sebagai: Adi
        //
        // Kalau fallback-nya kosong:
        // =IFERROR(...,"")
        // akan ditampilkan kosong.
        if (preg_match('/,\s*"((?:[^"]|"")*)"\s*\)\s*$/u', $value, $match)) {
            $fallback = trim(str_replace('""', '"', $match[1]));

            if ($fallback !== '' && stripos($fallback, 'COMPUTED_VALUE') === false) {
                return $fallback;
            }
        }

        return $emptyValue;
    }

    private function getManualTankAllowedRanges($kategori, $kelas)
    {
        $globalMin = (int) (\DB::table('settings')->where('key', 'tank_range_min')->value('value') ?? 1);
        $globalMax = (int) (\DB::table('settings')->where('key', 'tank_range_max')->value('value') ?? 1000);

        $classRanges = json_decode(
            \DB::table('settings')->where('key', 'tank_class_ranges')->value('value'),
            true
        );

        if (!is_array($classRanges)) {
            $classRanges = [];
        }

        $myMin = $globalMin;
        $myMax = $globalMax;
        $hasSubRange = false;

        if ($kelas && isset($classRanges[$kelas]['kategori'][$kategori])) {
            $myMin = (int) ($classRanges[$kelas]['kategori'][$kategori]['min'] ?? $globalMin);
            $myMax = (int) ($classRanges[$kelas]['kategori'][$kategori]['max'] ?? $globalMax);
            $hasSubRange = true;
        }

        if (
            !$hasSubRange &&
            in_array($kategori, \App\Helpers\Taxonomy::noKelasNames(), true) &&
            isset($classRanges[$kategori]['kategori'][$kategori])
        ) {
            $myMin = (int) ($classRanges[$kategori]['kategori'][$kategori]['min'] ?? $globalMin);
            $myMax = (int) ($classRanges[$kategori]['kategori'][$kategori]['max'] ?? $globalMax);
            $hasSubRange = true;
        }

        if ($myMin > $myMax) {
            throw new \Exception('Rentang nomor tank tidak valid.');
        }

        $excludedRanges = [];
        $myLookupKey = $kelas ?: $kategori;

        foreach ($classRanges as $otherKelas => $otherData) {
            if (!isset($otherData['kategori']) || !is_array($otherData['kategori'])) {
                continue;
            }

            foreach ($otherData['kategori'] as $otherKat => $otherRange) {
                if ($otherKelas === $myLookupKey && $otherKat === $kategori) {
                    continue;
                }

                $oMin = (int) ($otherRange['min'] ?? 0);
                $oMax = (int) ($otherRange['max'] ?? 0);

                // Sama seperti logika acak nomor:
                // range kategori lain yang ketat di dalam range ini tidak boleh dipakai.
                if ($oMin > $myMin && $oMax < $myMax) {
                    $excludedRanges[] = [
                        'min' => $oMin,
                        'max' => $oMax,
                    ];
                }
            }
        }

        usort($excludedRanges, function ($a, $b) {
            return $a['min'] <=> $b['min'];
        });

        $availableRanges = [];
        $cursor = $myMin;

        foreach ($excludedRanges as $ex) {
            if ($ex['min'] > $cursor) {
                $availableRanges[] = [
                    'min' => $cursor,
                    'max' => $ex['min'] - 1,
                ];
            }

            $cursor = $ex['max'] + 1;
        }

        if ($cursor <= $myMax) {
            $availableRanges[] = [
                'min' => $cursor,
                'max' => $myMax,
            ];
        }

        if (empty($availableRanges)) {
            throw new \Exception('Tidak ada rentang nomor tank tersedia untuk kategori ini.');
        }

        $label = $hasSubRange
            ? ($kelas ? "Kategori {$kategori} Kelas {$kelas}" : "Kategori {$kategori} Tanpa Kelas")
            : "Rentang Global {$myMin}-{$myMax}";

        return [$availableRanges, $label];
    }

    private function tankNumberInsideRanges($number, array $ranges)
    {
        foreach ($ranges as $range) {
            if ($number >= (int) $range['min'] && $number <= (int) $range['max']) {
                return true;
            }
        }

        return false;
    }

    private function formatTankRanges(array $ranges)
    {
        return collect($ranges)
            ->map(function ($range) {
                return $range['min'] . '-' . $range['max'];
            })
            ->implode(', ');
    }

    // ★ ISI MANUAL NOMOR TANK — validasi identik dengan acak (rentang global + per-kategori) + cek unik
    public function setTankManual(Request $request)
    {
        $ikanId = $request->input('ikan_id');
        $nomor  = (int) $request->input('nomor_tank');

        $ikan = \App\Models\Ikan::find($ikanId);
        if (!$ikan) {
            return response()->json(['success' => false, 'message' => 'Ikan tidak ditemukan.'], 404);
        }
        if ($nomor < 1) {
            return response()->json(['success' => false, 'message' => 'Nomor tank tidak valid.'], 422);
        }

        // Nomor belum dipakai ikan lain
        $dipakai = \App\Models\Ikan::where('nomor_tank', $nomor)
            ->where('id', '!=', $ikan->id)
            ->exists();
        if ($dipakai) {
            return response()->json(['success' => false, 'message' => "Nomor tank {$nomor} sudah dipakai ikan lain."], 422);
        }

        // Validasi rentang — REUSE helper yang sama dengan acak
        try {
            [$availableRanges, $label] = $this->getManualTankAllowedRanges($ikan->kategori, $ikan->kelas);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        if (!$this->tankNumberInsideRanges($nomor, $availableRanges)) {
            return response()->json([
                'success' => false,
                'message' => "Nomor {$nomor} di luar rentang {$label}. Rentang valid: " . $this->formatTankRanges($availableRanges) . '.',
            ], 422);
        }

        $ikan->nomor_tank = $nomor;
        $ikan->save();

        return response()->json([
            'success'    => true,
            'nomor_tank' => $nomor,
            'message'    => "Nomor tank {$nomor} berhasil ditetapkan untuk {$ikan->nama_peserta}.",
        ]);
    }

    public function getDashboardStats()
    {
        $totalIkan = Ikan::whereNotNull('nomor_tank')->count();
        $totalIkanBelumTank = Ikan::whereNull('nomor_tank')->count();
        $totalIkanSemua = $totalIkan + $totalIkanBelumTank;

        $pesertaBelumTank = Peserta::whereHas('ikans', function ($q) {
            $q->whereNull('nomor_tank');
        })->count();

        $juriAktif = Scoring::whereNotNull('juri_id')->distinct('juri_id')->count('juri_id');

        // Hitung status & kategori dari data yang sudah ada
        $allIkanIds = Ikan::whereNotNull('nomor_tank')->pluck('id');
        $latestScorings = Scoring::whereIn('ikan_id', $allIkanIds)
            ->selectRaw('ikan_id, MAX(id) as latest_id')
            ->groupBy('ikan_id')
            ->pluck('latest_id');
        $latestScoringList = Scoring::whereIn('id', $latestScorings)->get();

        $sudahDinilai = $latestScoringList->count();
        $grandEdited  = $latestScoringList->where('edited_by_grand_juri', true)->count();
        $belumDinilai = max(0, $totalIkan - $latestScoringList->count());

        $perKategori = Ikan::whereNotNull('nomor_tank')
            ->selectRaw('kategori, COUNT(*) as total')
            ->groupBy('kategori')
            ->orderByDesc('total')
            ->pluck('total', 'kategori')
            ->toArray();

        // Hitung total & rata-rata dari SEMUA juri per ikan
        $ikanTotalMap = Ikan::whereNotNull('nomor_tank')
            ->whereHas('scorings', function ($q) {
                $q->whereNotNull('total_nilai');
            })
            ->with('scorings')
            ->get()
            ->mapWithKeys(function ($ikan) {
                $total = 0;
                foreach ($ikan->scorings as $s) {
                    $total += $s->total_nilai ?? 0;
                }
                return [$ikan->id => $total];
            })
            ->filter();

        $avgScore = $ikanTotalMap->count() > 0 ? round($ikanTotalMap->avg()) : 0;

        $top10 = Ikan::whereIn('id', $ikanTotalMap->keys())
            ->whereNotNull('nomor_tank')
            ->with(['peserta', 'scorings' => function ($q) {
                $q->whereNotNull('total_nilai');
            }])
            ->get()
            ->map(function ($ikan) use ($ikanTotalMap) {
                $avgDetail = [];
                foreach ($ikan->scorings as $s) {
                    if ($s->nilai_detail && is_array($s->nilai_detail)) {
                        foreach ($s->nilai_detail as $kat => $fields) {
                            foreach ($fields as $fid => $val) {
                                if (!isset($avgDetail[$kat][$fid])) {
                                    $avgDetail[$kat][$fid] = ['sum' => 0, 'count' => 0];
                                }
                                $avgDetail[$kat][$fid]['sum'] += (float)($val ?? 0);
                                $avgDetail[$kat][$fid]['count']++;
                            }
                        }
                    }
                }
                $finalAvgDetail = [];
                foreach ($avgDetail as $kat => $fields) {
                    $finalAvgDetail[$kat] = [];
                    foreach ($fields as $fid => $d) {
                        $finalAvgDetail[$kat][$fid] = $d['count'] > 0
                            ? $d['sum'] / $d['count']
                            : 0;
                    }
                }
                // ★ Ambil defect data: prioritas Grand Juri edit, fallback ke scoring terbaru
                $mergedDefect = [
                    'raw_head_penalty'    => ['0'],
                    'raw_face_penalty'    => ['0'],
                    'raw_body_penalty'    => ['0'],
                    'raw_finnage_penalty' => ['0'],
                ];
                $grandEdited = $ikan->scorings->first(function ($s) { return $s->edited_by_grand_juri; });
                $defectSource = $grandEdited ?: $ikan->scorings->sortByDesc('updated_at')->first();
                if ($defectSource) {
                    $mergedDefect['raw_head_penalty']    = $defectSource->raw_head_penalty    ?: ['0'];
                    $mergedDefect['raw_face_penalty']    = $defectSource->raw_face_penalty    ?: ['0'];
                    $mergedDefect['raw_body_penalty']    = $defectSource->raw_body_penalty    ?: ['0'];
                    $mergedDefect['raw_finnage_penalty'] = $defectSource->raw_finnage_penalty ?: ['0'];
                }

                $point = PointCalculator::hitungPoint($ikan->kategori, $finalAvgDetail, $mergedDefect);

                return [
                    'nama'       => $ikan->nama_peserta ?? 'Unknown',
                    'total'      => $ikanTotalMap[$ikan->id],
                    'point'      => (float) $point,
                    'kategori'   => $ikan->kategori ?? '—',
                    'kelas'      => $ikan->kelas ?? '—',
                    'nomor_tank' => $ikan->nomor_tank ?? '—',
                ];
            })
            ->sortByDesc('point')
            ->take(10)
            ->values()
            ->toArray();

        // SELALU gunakan global range untuk card sisa tank
        $minGlobal = (int) (\DB::table('settings')->where('key', 'tank_range_min')->value('value') ?? 1);
        $maxGlobal = (int) (\DB::table('settings')->where('key', 'tank_range_max')->value('value') ?? 1000);
        $maxTankTotal = $maxGlobal - $minGlobal + 1;

        $pesertaGroups = Ikan::select('nama_peserta', 'jenis_keanggotaan', 'detail_anggota', 'nomor_tank')
            ->get()
            ->groupBy(function ($ikan) {
                $nama   = $this->cleanExcelDisplayValue($ikan->nama_peserta, '');
                $jenis  = $this->cleanExcelDisplayValue($ikan->jenis_keanggotaan, '-');
                $detail = $this->cleanExcelDisplayValue($ikan->detail_anggota, '-');

                return mb_strtolower($nama ?: '__kosong__') . '|' .
                    mb_strtolower($jenis ?: '-') . '|' .
                    mb_strtolower($detail ?: '-');
            });

        $totalPesertaUnik = $pesertaGroups->count();

        $pesertaBelumTank = $pesertaGroups->filter(function ($items) {
            return $items->whereNull('nomor_tank')->count() > 0;
        })->count();

        $pesertaSudahTank = max(0, $totalPesertaUnik - $pesertaBelumTank);

        $sisaTank = max(0, $maxTankTotal - $totalIkan);

        return response()->json([
            'total_peserta'  => $totalIkan,
            'sudah_dinilai'  => $sudahDinilai,
            'grand_edited'   => $grandEdited,
            'belum_dinilai'  => $belumDinilai,
            'juri_aktif'     => $juriAktif,
            'rata_rata'      => $avgScore,
            'total_peserta_unik' => $totalPesertaUnik,
            'peserta_sudah_tank' => $pesertaSudahTank,
            'peserta_belum_tank' => $pesertaBelumTank,
            'ikan_belum_tank'    => $totalIkanBelumTank,
            'total_ikan_semua'   => $totalIkanSemua,
            'sisa_tank'          => $sisaTank,
            'max_tank'           => $maxTankTotal,
            'global_range_min' => $minGlobal,
            'global_range_max' => $maxGlobal,
            'per_kategori'   => $perKategori,
            'top_10'         => $top10,
        ]);
    }

    public function getScoringData(Request $request)
    {
    $query = Ikan::query()
        ->withCount('fotos')
        /* ★ Load SEMUA ikan, termasuk yang belum punya nomor tank */
        ->with(['peserta', 'scorings' => function ($q) {
            $q->orderBy('created_at', 'desc');
        }, 'scorings.juri', 'scorings.grandJuri', 'bonusPoints']);

        if ($request->filled('search')) {
            $s = trim($request->search);

            $query->where(function ($q) use ($s) {
                // Cari dari snapshot ikan
                $q->where('nama_peserta', 'LIKE', '%' . $s . '%')
                ->orWhere('detail_anggota', 'LIKE', '%' . $s . '%')
                ->orWhere('nomor_tank', 'LIKE', '%' . $s . '%')

                // Cari juga dari profil peserta
                ->orWhereHas('peserta', function ($q2) use ($s) {
                    $q2->where('nama_peserta', 'LIKE', '%' . $s . '%')
                        ->orWhere('detail_anggota', 'LIKE', '%' . $s . '%');
                });
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }
        if ($request->filled('tank')) {
            $query->where('nomor_tank', $request->tank);
        }
        if ($request->filled('status')) {
            switch ($request->status) {
                case 'dinilai':
                    $query->whereHas('scorings');
                    break;

                case 'grand':
                    $query->whereHas('scorings', function ($q) {
                        $q->where('edited_by_grand_juri', true);
                    });
                    break;

                case 'belum':
                    // Belum dinilai, tapi sudah punya nomor tank.
                    $query->whereNotNull('nomor_tank')
                        ->whereDoesntHave('scorings');
                    break;

                case 'no_tank':
                    // Ikan yang belum dapat nomor tank.
                    $query->whereNull('nomor_tank');
                    break;

                case 'magang':
                    // ★ JURI MAGANG: ikan yang punya minimal satu input nilai dari juri magang.
                    //   withMagang() wajib, karena global scope mengeluarkan baris magang dari
                    //   relasi scorings default — whereHas('scorings') tidak akan pernah cocok.
                    $magangIkanIds = \Schema::hasColumn('scorings', 'is_magang')
                        ? \App\Models\Scoring::withMagang()
                            ->where('is_magang', true)
                            ->pluck('ikan_id')
                            ->unique()
                            ->values()
                        : collect();
                    $query->whereIn('id', $magangIkanIds);
                    break;
            }
        }

        $totalJuriAll = \App\Models\User::where('role', 'juri')->count();

        /* ★ [FIX 500] Peta nilai magang per ikan — diambil SEKALI di luar loop.
           Penyebab error 500 sebelumnya: $magangByIkan dipakai di dalam closure map
           tapi tidak pernah didefinisikan dan tidak dimasukkan ke use(). */
        $magangByIkan = collect();
        if (\Schema::hasColumn('scorings', 'is_magang')) {
            $magangByIkan = \App\Models\Scoring::withMagang()
                ->where('is_magang', true)
                ->get()
                ->groupBy('ikan_id');
        }

        $data = $query
            ->orderByRaw('CASE WHEN nomor_tank IS NULL THEN 1 ELSE 0 END')
            ->orderBy('nomor_tank')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($ikan) use ($totalJuriAll, $magangByIkan) {
            $peserta = $ikan->peserta;
            $scorings = $ikan->scorings;
            $latestScoring = $scorings->first();

            /* ★ Build juri list (semua juri) */
            $juriList = [];
            $grandJuriEditors = [];
            $grandJuriName = null;
            $latestNilai = null;
            $latestKelas = null;

            foreach ($scorings as $s) {
                if ($s->juri) {
                    $juriList[] = [
                        'name'     => $s->juri->name,
                        'is_grand' => false,
                    ];
                }
                if ($s->edited_by_grand_juri && $s->grandJuri) {
                    $gjName = $s->grandJuri->name;
                    if (!in_array($gjName, $grandJuriEditors)) {
                        $grandJuriEditors[] = $gjName;
                    }
                    $grandJuriName = $gjName;
                }
            }

            foreach ($grandJuriEditors as $gjName) {
                $juriList[] = [
                    'name'      => $gjName,
                    'is_grand'  => true,
                    'is_editor' => true,
                ];
            }

            /* ★ JURI MAGANG (kolom Dinilai Oleh): baris magang tidak ada di $scorings
               karena global scope, jadi diambil terpisah lewat withMagang().
               Ini hanya menambah daftar nama untuk tampilan — TIDAK menyentuh
               total_nilai_semua / jumlah_juri / point yang dihitung di atas. */
            $magangRows = $magangByIkan->get($ikan->id, collect())->sortBy('created_at')->values();

            foreach ($magangRows as $m) {
                if ($m->juri) {
                    $juriList[] = [
                        'name'      => $m->juri->name,
                        'is_grand'  => false,
                        'is_magang' => true,
                    ];
                }
            }

            if ($latestScoring) {
                $latestNilai = $latestScoring->nilai_detail;
                $latestKelas = $latestScoring->kelas;
            }

            /* ★ Hitung dari SEMUA juri (sama persis logika Grand Jury) */
            $totalNilaiSemua = 0;
            $jumlahJuriYangNilai = 0;
            $avgDetail = [];

            foreach ($scorings as $s) {
                if ($s->total_nilai) {
                    $totalNilaiSemua += $s->total_nilai;
                    $jumlahJuriYangNilai++;
                }
                if ($s->nilai_detail && is_array($s->nilai_detail)) {
                    foreach ($s->nilai_detail as $kat => $fields) {
                        foreach ($fields as $fid => $val) {
                            if (!isset($avgDetail[$kat][$fid])) {
                                $avgDetail[$kat][$fid] = ['sum' => 0, 'count' => 0];
                            }
                            $avgDetail[$kat][$fid]['sum'] += (float)($val ?? 0);
                            $avgDetail[$kat][$fid]['count']++;
                        }
                    }
                }
            }

            $finalAvgDetail = [];
            if ($jumlahJuriYangNilai > 0) {
                foreach ($avgDetail as $kat => $fields) {
                    $finalAvgDetail[$kat] = [];
                    foreach ($fields as $fid => $d) {
                        $finalAvgDetail[$kat][$fid] = $d['count'] > 0
                            ? $d['sum'] / $d['count']
                            : 0;
                    }
                }
            }

            // ★ Ambil defect data: prioritas Grand Juri edit, fallback ke scoring terbaru
            $mergedDefect = [
                'raw_head_penalty'    => ['0'],
                'raw_face_penalty'    => ['0'],
                'raw_body_penalty'    => ['0'],
                'raw_finnage_penalty' => ['0'],
            ];
            $grandEdited = $scorings->first(function ($s) { return $s->edited_by_grand_juri; });
            $defectSource = $grandEdited ?: $scorings->sortByDesc('updated_at')->first();
            if ($defectSource) {
                $mergedDefect['raw_head_penalty']    = $defectSource->raw_head_penalty    ?: ['0'];
                $mergedDefect['raw_face_penalty']    = $defectSource->raw_face_penalty    ?: ['0'];
                $mergedDefect['raw_body_penalty']    = $defectSource->raw_body_penalty    ?: ['0'];
                $mergedDefect['raw_finnage_penalty'] = $defectSource->raw_finnage_penalty ?: ['0'];
            }

            $totalPoint = PointCalculator::hitungPoint($ikan->kategori, $finalAvgDetail, $mergedDefect);

            $pointConfig = ScoringPointConfig::where('kategori', $ikan->kategori)->first();

            /* ★ [JURI MAGANG] Total nilai & point milik juri magang, dihitung TERPISAH.
               Tidak mengubah $totalPoint / agregasi resmi di atas. */
            $magangTotalNilai = 0;
            $magangTotalPoint = 0;
            $magangJumlah     = 0;
            foreach ($magangByIkan->get($ikan->id, collect()) as $m) {
                $magangJumlah++;
                $magangTotalNilai += (int) ($m->total_nilai ?? 0);
                $detailMagang = ($m->nilai_detail && is_array($m->nilai_detail)) ? $m->nilai_detail : [];
                if (!empty($detailMagang)) {
                    $magangTotalPoint += (float) \App\Helpers\PointCalculator::hitungPoint($ikan->kategori, $detailMagang, [
                        'raw_head_penalty'    => $m->raw_head_penalty ?? ['0'],
                        'raw_face_penalty'    => $m->raw_face_penalty ?? ['0'],
                        'raw_body_penalty'    => $m->raw_body_penalty ?? ['0'],
                        'raw_finnage_penalty' => $m->raw_finnage_penalty ?? ['0'],
                    ]);
                }
            }

            $allScoringsData = $scorings->map(function ($s) {
                $defectInput = [
                    'raw_head_penalty'    => $s->raw_head_penalty ?? ['0'],
                    'raw_face_penalty'    => $s->raw_face_penalty ?? ['0'],
                    'raw_body_penalty'    => $s->raw_body_penalty ?? ['0'],
                    'raw_finnage_penalty' => $s->raw_finnage_penalty ?? ['0'],
                ];
                $defectEval = \App\Helpers\PointCalculator::evaluateDefects($defectInput);

                return [
                    'juri_name'         => $s->juri ? $s->juri->name : '—',
                    'is_grand'          => false,
                    'edited_by_grand'   => (bool) $s->edited_by_grand_juri,
                    'grand_juri_name'   => ($s->edited_by_grand_juri && $s->grandJuri) ? $s->grandJuri->name : null,
                    'nilai_detail'      => $s->nilai_detail,
                    'total_nilai'       => $s->total_nilai ?? 0,
                    'raw_head_penalty'  => $s->raw_head_penalty,
                    'raw_face_penalty'  => $s->raw_face_penalty,
                    'raw_body_penalty'  => $s->raw_body_penalty,
                    'raw_finnage_penalty'=> $s->raw_finnage_penalty,
                    'defect_eval'       => $defectEval,
                ];
            })->values()->toArray();

            /* ★ JURI MAGANG (tampilan saja): baris nilai magang ditampilkan DI AKHIR
               daftar dengan label "(MAGANG)". Perhitungan resmi di atas memakai
               $scorings (baris resmi), jadi rata-rata/jumlah juri tidak berubah. */
            $magangScoringsAdmin = $magangByIkan->get($ikan->id, collect())->sortBy('created_at')->values();

            foreach ($magangScoringsAdmin as $m) {
                $defectInputMagang = [
                    'raw_head_penalty'    => $m->raw_head_penalty ?? ['0'],
                    'raw_face_penalty'    => $m->raw_face_penalty ?? ['0'],
                    'raw_body_penalty'    => $m->raw_body_penalty ?? ['0'],
                    'raw_finnage_penalty' => $m->raw_finnage_penalty ?? ['0'],
                ];

                $allScoringsData[] = [
                    'juri_name'          => ($m->juri ? $m->juri->name : '—') . ' (MAGANG)',
                    'is_magang'          => true,
                    'is_grand'           => false,
                    'edited_by_grand'    => false,
                    'grand_juri_name'    => null,
                    'nilai_detail'       => $m->nilai_detail,
                    'total_nilai'        => $m->total_nilai ?? 0,
                    'raw_head_penalty'   => $defectInputMagang['raw_head_penalty'],
                    'raw_face_penalty'   => $defectInputMagang['raw_face_penalty'],
                    'raw_body_penalty'   => $defectInputMagang['raw_body_penalty'],
                    'raw_finnage_penalty'=> $defectInputMagang['raw_finnage_penalty'],
                    'defect_eval'        => \App\Helpers\PointCalculator::evaluateDefects($defectInputMagang),
                ];
            }

            $detailListPerJuri = $scorings->map(function ($s) {
                return [
                    'juri_name'   => $s->juri ? $s->juri->name : '—',
                    'is_grand'    => false,
                    'total_nilai' => $s->total_nilai ?? 0,
                ];
            })->values()->toArray();

            return [
                'id'                 => $ikan->id,
                'peserta_id'         => $ikan->peserta_id,
                'has_foto'               => ($ikan->fotos_count ?? 0) > 0,
                'foto_count'             => (int) ($ikan->fotos_count ?? 0),
                'nama_peserta'      => $ikan->nama_peserta ?? optional($peserta)->nama_peserta ?? 'Unknown',
                'kategori'          => $ikan->kategori,
                'kelas'             => $latestKelas ?? $ikan->kelas ?? '-',
                'nomor_tank'        => $ikan->nomor_tank,
                'detail_anggota'    => $ikan->detail_anggota ?? optional($peserta)->detail_anggota ?? '—',
                'jenis_keanggotaan' => $ikan->jenis_keanggotaan ?? optional($peserta)->jenis_keanggotaan ?? 'perorangan',
                'juri_list'          => $juriList,
                'grand_juri_nama'    => $grandJuriName,
                'total_nilai'        => $latestScoring?->total_nilai ?? 0,
                'total_nilai_semua'  => $totalNilaiSemua,
                'jumlah_juri'        => $jumlahJuriYangNilai,
                'nilai_detail'       => $latestNilai,
                'status'             => !$ikan->nomor_tank
                ? 'Belum Dapat Tank'
                : ($latestScoring
                    ? ($latestScoring->edited_by_grand_juri ? 'Grand Juri Edit' : 'Sudah Dinilai')
                    : 'Belum Dinilai'),
                'total_point'        => (float) $totalPoint,
                'bonus_list'         => $ikan->bonusPoints->pluck('bonus_type')->toArray(),
                'total_bonus'        => (int) $ikan->bonusPoints->sum('points'),
                'final_point'        => (float) $totalPoint + (int) $ikan->bonusPoints->sum('points'),
                'point_config'       => $pointConfig ? [
                    'overall' => (float)$pointConfig->overall_bobot,
                    'head'    => (float)$pointConfig->head_bobot,
                    'face'    => (float)$pointConfig->face_bobot,
                    'body'    => (float)$pointConfig->body_bobot,
                    'marking' => (float)$pointConfig->marking_bobot,
                    'pearl'   => (float)$pointConfig->pearl_bobot,
                    'color'   => (float)$pointConfig->color_bobot,
                    'finnage' => (float)$pointConfig->finnage_bobot,
                ] : null,
                'point_breakdown'    => $finalAvgDetail ? PointCalculator::hitungBreakdown($ikan->kategori, $finalAvgDetail, $mergedDefect) : null,
                'all_scorings'       => $allScoringsData,
                'detail_list_per_juri' => $detailListPerJuri,
                'is_locked'             => (bool) ($ikan->is_locked ?? false),
                'total_juri_all'        => $totalJuriAll,
                'submitted_juri_count'  => $scorings->count(),
                'dinilai_magang'        => $magangByIkan->has($ikan->id),
                'total_nilai_magang'    => $magangTotalNilai,
                'total_point_magang'    => round($magangTotalPoint, 2),
                'jumlah_magang'         => $magangJumlah,
            ];
        })->values();

        // ═══════════════════════════════════════════════
        // HITUNG RANK POINT UNTUK DATA PENILAIAN ADMIN
        // Dipakai oleh modal Kelola Bonus Point.
        // Bonus TIDAK menambah total_point, bonus menambah rank_point.
        // ═══════════════════════════════════════════════
        $rankMap = [];

        $rankGroups = $data
            ->filter(function ($item) {
                return !empty($item['is_locked'])
                    && !empty($item['nomor_tank'])
                    && isset($item['total_point'])
                    && (float) $item['total_point'] > 0;
            })
            ->groupBy(function ($item) {
                return ($item['kategori'] ?? '-') . '|' . ($item['kelas'] ?? '-');
            });

        foreach ($rankGroups as $groupKey => $items) {
            $rankItems = $items
                ->map(function ($item) {
                    return [
                        'ikan_id'     => (int) $item['id'],
                        'total_point' => (float) $item['total_point'],
                        'total_bonus' => (int) ($item['total_bonus'] ?? 0),
                    ];
                })
                ->values()
                ->toArray();

            $ranked = PointCalculator::hitungRankPoints($rankItems, 'total_point');

            foreach ($ranked as $idx => $r) {
                $ikanId = (int) $r['ikan_id'];
                $rankPoint = (int) ($r['rank_point'] ?? 0);
                $bonus = (int) ($r['total_bonus'] ?? 0);

                $rankMap[$ikanId] = [
                    'position'         => $idx + 1,
                    'rank_point'       => $rankPoint,
                    'final_rank_point' => $rankPoint + $bonus,
                ];
            }
        }

        $data = $data
            ->map(function ($item) use ($rankMap) {
                $ikanId = (int) $item['id'];
                $bonus = (int) ($item['total_bonus'] ?? 0);

                $rankInfo = $rankMap[$ikanId] ?? [
                    'position'         => 0,
                    'rank_point'       => 0,
                    'final_rank_point' => $bonus,
                ];

                $item['position'] = $rankInfo['position'];
                $item['rank_point'] = $rankInfo['rank_point'];
                $item['final_rank_point'] = $rankInfo['final_rank_point'];

                // Jangan pakai final_point untuk bonus lagi.
                // Dipertahankan agar kode lama tidak error, tapi nilainya disamakan dengan total_point.
                $item['final_point'] = (float) ($item['total_point'] ?? 0);

                return $item;
            })
            ->values()
            ->toArray();

        if ($request->filled('status')) {
            $filter = $request->status;
            $data = array_filter($data, function ($item) use ($filter) {
                if ($filter === 'dinilai') return $item['status'] === 'Sudah Dinilai';
                if ($filter === 'grand')   return $item['status'] === 'Grand Juri Edit';
                if ($filter === 'belum')   return $item['status'] === 'Belum Dinilai';
                return true;
            });
            $data = array_values($data);
        }

        return response()->json($data);
    }

    /* ═══════════════════════════════════════════
       CREATE USER, CHANGE ROLE, DELETE
       ═══════════════════════════════════════════ */
    public function createUser(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role'     => 'required|in:admin,juri,grand_juri,juri_magang,user',
        ]);

        $userId = \DB::table('users')->insertGetId([
            'name'           => $request->name,
            'email'          => $request->email,
            'password'       => bcrypt($request->password),
            'plain_password' => $request->password,
            'role'           => $request->role,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        \App\Models\PasswordHistory::create([
            'user_id'     => $userId,
            'old_password' => null,
            'new_password' => $request->password,
            'changed_by'   => auth()->user()->name,
        ]);

        // ★ AUTO-SYNC NAMA JURI
        try { $this->sheetsSync->syncNamaJuri(); } catch (\Exception $e) { \Log::warning('Sheets sync nama juri gagal (create user): ' . $e->getMessage()); }

        return response()->json([
            'success' => true, 
            'message' => 'User "' . $request->name . '" berhasil ditambahkan.'
        ]);
    }

    public function changeRole(Request $request)
    {
        $request->validate(['user_id' => 'required|exists:users,id', 'new_role' => 'required|in:admin,juri,grand_juri,juri_magang,user']);
        $user = User::find($request->user_id);
        if ($user->id === auth()->id()) return response()->json(['success' => false, 'message' => 'Tidak bisa mengubah role sendiri.'], 403);
        $user->update(['role' => $request->new_role]);

        // ★ AUTO-SYNC NAMA JURI
        try { $this->sheetsSync->syncNamaJuri(); } catch (\Exception $e) { \Log::warning('Sheets sync nama juri gagal (change role): ' . $e->getMessage()); }

        return response()->json(['success' => true, 'message' => 'Role berhasil diubah.']);
    }

    public function deleteUser(Request $request)
    {
        $request->validate(['user_id' => 'required|exists:users,id']);
        $user = User::find($request->user_id);
        if ($user->id === auth()->id()) return response()->json(['success' => false, 'message' => 'Tidak bisa menghapus akun sendiri.'], 403);
        $name = $user->name;

        // 1. Hapus data scoring jika user pernah menjadi Juri
        // ★ withMagang() agar nilai magang milik user ini ikut terhapus juga.
        \App\Models\Scoring::withMagang()->where('juri_id', $user->id)->delete();

        // 2. Hapus data scoring jika user pernah menjadi Grand Juri
        \App\Models\Scoring::withMagang()->where('grand_juri_id', $user->id)->delete();

        // 3. Hapus data peserta & ikan jika user adalah peserta biasa
        $peserta = \App\Models\Peserta::where('user_id', $user->id)->first();
        if ($peserta) {
            $ikanIds = \App\Models\Ikan::where('peserta_id', $peserta->id)->pluck('id');
            if ($ikanIds->isNotEmpty()) {
                \App\Models\Scoring::withMagang()->whereIn('ikan_id', $ikanIds)->delete();
                \App\Models\Ikan::whereIn('id', $ikanIds)->delete();
            }
            $peserta->delete();
        }

        // 4. Baru hapus user-nya
        $user->delete();

        // ★ AUTO-SYNC KE GOOGLE SHEETS
        try {
            if ($this->sheetsSync->isReady()) {
                $this->sheetsSync->syncSemuaPeserta();
                $this->sheetsSync->syncNamaJuri();
                $this->sheetsSync->syncHasilJuri();
            }
        } catch (\Exception $e) {
            \Log::warning('Sheets sync gagal saat hapus user: ' . $e->getMessage());
        }

        return response()->json(['success' => true, 'message' => 'User "' . $name . '" berhasil dihapus.']);
    }

        public function getStatDetail(Request $request)
    {
        $type = $request->query('type');
        if (!$type) return response()->json(['error' => 'Tipe wajib'], 422);

        $allIkanIds = Ikan::whereNotNull('nomor_tank')->pluck('id');
        $latestRows = Scoring::whereIn('ikan_id', $allIkanIds)
            ->selectRaw('ikan_id, MAX(id) as lid, MAX(CASE WHEN edited_by_grand_juri = 1 THEN 1 ELSE 0 END) as edited_by_grand_juri')
            ->groupBy('ikan_id')
            ->get()
            ->keyBy('ikan_id');

        switch ($type) {
            case 'total_ikan':
                $rows = Ikan::whereNotNull('nomor_tank')->with('peserta')->orderBy('nomor_tank')->get()->map(function ($i, $idx) {
                    return [$idx + 1, $i->nama_peserta ?? 'Unknown', $i->nomor_tank, $i->kategori ?? '—', $i->kelas ?? '—'];
                })->toArray();
                return response()->json(['title' => 'Total Ikan Terdaftar', 'columns' => ['#', 'PESERTA', 'TANK', 'KATEGORI', 'KELAS'], 'rows' => $rows]);

                case 'total_peserta':
                    $groups = Ikan::select('nama_peserta', 'jenis_keanggotaan', 'detail_anggota', 'nomor_tank')
                        ->get()
                        ->groupBy(function ($ikan) {
                            $nama   = $this->cleanExcelDisplayValue($ikan->nama_peserta, '');
                            $jenis  = $this->cleanExcelDisplayValue($ikan->jenis_keanggotaan, '-');
                            $detail = $this->cleanExcelDisplayValue($ikan->detail_anggota, '-');

                            return mb_strtolower($nama ?: '__kosong__') . '|' .
                                mb_strtolower($jenis ?: '-') . '|' .
                                mb_strtolower($detail ?: '-');
                        });

                    $rows = $groups->map(function ($items) {
                            $first = $items->first();

                            $namaPeserta = $this->cleanExcelDisplayValue($first->nama_peserta, '');
                            $jenis       = $this->cleanExcelDisplayValue($first->jenis_keanggotaan, '-');
                            $detail      = $this->cleanExcelDisplayValue($first->detail_anggota, '-');

                            $totalIkan = $items->count();
                            $belumTank = $items->whereNull('nomor_tank')->count();
                            $sudahTank = max(0, $totalIkan - $belumTank);

                            $keterangan = $belumTank > 0
                                ? 'belum mengacak nomor tank'
                                : 'sudah mengacak nomor tank';

                            return [
                                'nama_peserta'      => $namaPeserta,
                                'jenis_keanggotaan' => $jenis ?: '-',
                                'detail_anggota'    => $detail ?: '-',
                                'total_ikan'        => $totalIkan,
                                'sudah_tank'        => $sudahTank,
                                'belum_tank'        => $belumTank,
                                'keterangan'        => $keterangan,
                            ];
                        })
                        ->sortBy(function ($row) {
                            return mb_strtolower($row['nama_peserta'] ?: '');
                        })
                        ->values()
                        ->map(function ($row, $idx) {
                            return [
                                $idx + 1,
                                $row['nama_peserta'],
                                $row['jenis_keanggotaan'],
                                $row['detail_anggota'],
                                $row['total_ikan'],
                                $row['sudah_tank'],
                                $row['belum_tank'],
                                $row['keterangan'],
                            ];
                        })
                        ->toArray();

                    return response()->json([
                        'title'   => 'Total Peserta',
                        'columns' => ['#', 'NAMA PESERTA', 'JENIS', 'DETAIL', 'JUMLAH IKAN', 'SUDAH TANK', 'BELUM TANK', 'KETERANGAN'],
                        'rows'    => $rows,
                    ]);

            case 'sudah_dinilai':
                $sudahIds = $latestRows->keys()->toArray();
                $stats = Scoring::whereIn('ikan_id', $sudahIds)
                    ->selectRaw('ikan_id, COUNT(DISTINCT juri_id) as jml')
                    ->groupBy('ikan_id')->get()->keyBy('ikan_id');
                $rows = Ikan::whereIn('id', $sudahIds)->with('peserta')->orderBy('nomor_tank')->get()->map(function ($i, $idx) use ($stats) {
                    $s = $stats[$i->id] ?? null;
                    return [$idx + 1, $i->nama_peserta ?? 'Unknown', $i->nomor_tank, $i->kategori ?? '—', $i->kelas ?? '—', $s ? $s->jml : 0];
                })->toArray();
                return response()->json(['title' => 'Sudah Dinilai Juri', 'columns' => ['#', 'PESERTA', 'TANK', 'KATEGORI', 'KELAS', 'JURI'], 'rows' => $rows]);

            case 'grand_edit':
                $grandIds = $latestRows->filter(fn($r) => $r->edited_by_grand_juri)->keys()->toArray();
                $grandLatestIds = Scoring::whereIn('ikan_id', $grandIds)
                    ->where('edited_by_grand_juri', true)
                    ->selectRaw('ikan_id, MAX(id) as lid')
                    ->groupBy('ikan_id')
                    ->pluck('lid');
                $rows = Scoring::whereIn('id', $grandLatestIds)
                    ->with(['ikan.peserta', 'grandJuri'])
                    ->orderByDesc('total_nilai')
                    ->get()
                    ->map(function ($s, $idx) {
                        return [$idx + 1, $s->ikan->peserta->nama_peserta ?? 'Unknown', $s->ikan->nomor_tank, $s->ikan->kategori ?? '—', $s->kelas ?? $s->ikan->kelas ?? '—', $s->grandJuri ? $s->grandJuri->name : '—', $s->total_nilai ?? 0];
                    })->toArray();
                return response()->json(['title' => 'Grand Juri Edit', 'columns' => ['#', 'PESERTA', 'TANK', 'KATEGORI', 'KELAS', 'GRAND JURI EDITOR', 'TOTAL NILAI'], 'rows' => $rows]);

            case 'belum_dinilai':
                $scoredIds = $latestRows->keys()->toArray();
                $rows = Ikan::whereNotNull('nomor_tank')
                    ->whereNotIn('id', $scoredIds)
                    ->with('peserta')
                    ->orderBy('nomor_tank')
                    ->get()
                    ->map(function ($i, $idx) {
                        return [$idx + 1, $i->nama_peserta ?? 'Unknown', $i->nomor_tank, $i->kategori ?? '—', $i->kelas ?? '—'];
                    })->toArray();
                return response()->json(['title' => 'Belum Dinilai', 'columns' => ['#', 'PESERTA', 'TANK', 'KATEGORI', 'KELAS'], 'rows' => $rows]);

            case 'juri_aktif':
                $rows = \DB::table('scorings')
                    ->join('users', 'scorings.juri_id', '=', 'users.id')
                    ->whereNotNull('scorings.juri_id')
                    ->selectRaw('scorings.juri_id, users.name, users.role, COUNT(DISTINCT scorings.ikan_id) as total')
                    ->groupBy('scorings.juri_id', 'users.name', 'users.role')
                    ->orderByDesc('total')
                    ->get()
                    ->map(function ($r, $idx) {
                        $rl = ['juri' => 'Juri', 'grand_juri' => 'Grand Juri', 'admin' => 'Admin'];
                        return [$idx + 1, $r->name, $rl[$r->role] ?? $r->role, $r->total];
                    })->toArray();
                return response()->json(['title' => 'Juri Aktif', 'columns' => ['#', 'NAMA JURI', 'ROLE', 'PESERTA DINILAI'], 'rows' => $rows]);

            default:
                return response()->json(['error' => 'Tipe tidak valid'], 422);
        }
    }

    public function deleteIkan(Request $request)
    {
        $request->validate([
            'ikan_id' => 'required|exists:ikans,id',
        ]);

        $ikan = Ikan::find($request->ikan_id);

        // Hapus semua nilai scoring terkait ikan ini
        // ★ withMagang() agar nilai magang pada ikan ini ikut terhapus.
        Scoring::withMagang()->where('ikan_id', $ikan->id)->delete();

        // Hapus data ikan
        $ikan->delete();

        // ★ AUTO-SYNC KE GOOGLE SHEETS
        try {
            if ($this->sheetsSync->isReady()) {
                $this->sheetsSync->syncSemuaPeserta();
                $this->sheetsSync->syncHasilJuri();
            }
        } catch (\Exception $e) {
            \Log::warning('Sheets sync gagal saat hapus ikan: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true, 
            'message' => 'Data ikan beserta nilai penilaiannya berhasil dihapus.'
        ]);
    }

        const BONUS_TYPES = [
        'best_of_the_best' => 'BEST OF THE BEST',
        'best_of_show'     => 'BEST OF SHOW',
        'grand_champion'   => 'GRAND CHAMPION',
        'young_champion'   => 'YOUNG CHAMPION',
        'junior'           => 'JUNIOR CHAMPION',
        'baby_champion'    => 'BABY CHAMPION',
        'mini_champion'    => 'MINI CHAMPION',
    ];

    public function bulkDeleteIkan(Request $request)
    {
        $request->validate([
            'ikan_ids'   => 'required|array|min:1',
            'ikan_ids.*' => 'integer', // ★ Hapus 'exists:ikans,id' — sangat lambat untuk array besar (1 query per ID)
        ]);

        $ikanIds = $request->ikan_ids;

        // ★ Bungkus dalam transaction agar atomic & sedikit lebih cepat
        \DB::transaction(function () use ($ikanIds) {
            Scoring::withMagang()->whereIn('ikan_id', $ikanIds)->delete();
            \App\Models\IkanBonusPoint::whereIn('ikan_id', $ikanIds)->delete();
            Ikan::whereIn('id', $ikanIds)->delete();
        });

        $deletedCount = count($ikanIds);

        // ★ DEFER Google Sheets sync — jalankan SETELAH response terkirim ke browser.
        //   User langsung dapat respons sukses, sync berjalan di background.
        $sheetsSync = $this->sheetsSync;
        app()->terminating(function () use ($sheetsSync) {
            try {
                if ($sheetsSync->isReady()) {
                    $sheetsSync->syncSemuaPeserta();
                    $sheetsSync->syncHasilJuri();
                }
            } catch (\Exception $e) {
                \Log::warning('Sheets sync gagal saat bulk delete ikan: ' . $e->getMessage());
            }
        });

        return response()->json([
            'success'       => true,
            'message'       => $deletedCount . ' data ikan beserta nilai penilaiannya berhasil dihapus.',
            'deleted_count' => $deletedCount,
        ]);
    }

    public function resetAllParticipants(Request $request)
    {
        $request->validate([
            'mode'          => 'required|in:scores_only,users_only,all',
            'confirm_text'  => 'required|string',
            'confirm_check' => 'required|accepted',
        ]);

        if (trim($request->confirm_text) !== 'RESET PESERTA') {
            return response()->json([
                'success' => false,
                'message' => 'Teks verifikasi tidak sesuai. Ketik RESET PESERTA untuk melanjutkan.',
            ], 422);
        }

        $mode = $request->mode;
        $now = now();

        $result = \DB::transaction(function () use ($mode, $now) {
            $userIds = User::where('role', 'user')
                ->where('id', '!=', auth()->id())
                ->pluck('id');

            $pesertaIds = Peserta::whereIn('user_id', $userIds)->pluck('id');
            $ikanIds = Ikan::whereIn('peserta_id', $pesertaIds)->pluck('id');

            $deletedScorings = 0;
            $deletedBonus = 0;
            $deletedNominasi = 0;
            $updatedIkan = 0;
            $updatedPeserta = 0;
            $deletedIkan = 0;
            $deletedPeserta = 0;
            $deletedUsers = 0;

            if ($ikanIds->isNotEmpty()) {
                // ★ withMagang() — reset juga nilai magang.
                $deletedScorings += Scoring::withMagang()->whereIn('ikan_id', $ikanIds)->delete();
                $deletedBonus += \App\Models\IkanBonusPoint::whereIn('ikan_id', $ikanIds)->delete();
                $deletedNominasi += Nominasi::whereIn('ikan_id', $ikanIds)->delete();
            }

            if ($mode === 'users_only' || $mode === 'all') {
                if ($userIds->isNotEmpty()) {
                    // ★ withMagang() — hapus juga baris nilai magang milik user yang direset.
                    $deletedScorings += Scoring::withMagang()->whereIn('juri_id', $userIds)
                        ->orWhereIn('grand_juri_id', $userIds)
                        ->delete();

                    $deletedNominasi += Nominasi::whereIn('juri_id', $userIds)->delete();

                    $deletedBonus += \App\Models\IkanBonusPoint::whereIn('added_by', $userIds)->delete();
                }

                if ($ikanIds->isNotEmpty()) {
                    $deletedIkan = Ikan::whereIn('id', $ikanIds)->delete();
                }

                if ($pesertaIds->isNotEmpty()) {
                    $deletedPeserta = Peserta::whereIn('id', $pesertaIds)->delete();
                }

                if ($userIds->isNotEmpty()) {
                    $deletedUsers = User::whereIn('id', $userIds)->delete();
                }
            }

            if ($mode === 'scores_only') {
                if ($ikanIds->isNotEmpty()) {
                    $updatedIkan = Ikan::whereIn('id', $ikanIds)->update([
                        'is_locked'         => false,
                        'is_mvp'            => false,
                        'is_team_champion'  => false,
                        'updated_at'        => $now,
                    ]);
                }

                if ($pesertaIds->isNotEmpty()) {
                    $updatedPeserta = Peserta::whereIn('id', $pesertaIds)->update([
                        'result_unlocked_at'          => null,
                        'is_mvp_submitted'            => false,
                        'is_team_champion_submitted'  => false,
                        'updated_at'                  => $now,
                    ]);
                }
            }

            \DB::table('settings')->updateOrInsert(
                ['key' => 'participants_reset_info'],
                [
                    'value' => json_encode([
                        'mode'      => $mode,
                        'reset_by'  => auth()->id(),
                        'reset_at'  => $now->toDateTimeString(),
                    ]),
                    'updated_at' => $now,
                ]
            );

            return [
                'mode'             => $mode,
                'users_target'     => $userIds->count(),
                'peserta_target'   => $pesertaIds->count(),
                'ikan_target'      => $ikanIds->count(),
                'deleted_scoring'  => $deletedScorings,
                'deleted_bonus'    => $deletedBonus,
                'deleted_nominasi' => $deletedNominasi,
                'updated_ikan'     => $updatedIkan,
                'updated_peserta'  => $updatedPeserta,
                'deleted_ikan'     => $deletedIkan,
                'deleted_peserta'  => $deletedPeserta,
                'deleted_users'    => $deletedUsers,
            ];
        });

        $sync = $this->sheetsSync;

        try {
            app()->terminating(function () use ($sync) {
                try {
                    if (!$sync->isReady()) return;

                    $methods = [
                        'syncSemuaPeserta',
                        'syncPlotingTank',
                        'syncSemuaNominasi',
                        'syncSemuaPilNom',
                        'syncHasilJuri',
                        'syncHasilNominasi',
                        'syncMvp',
                    ];

                    foreach ($methods as $method) {
                        if (method_exists($sync, $method)) {
                            try {
                                $sync->{$method}();
                            } catch (\Throwable $e) {
                                \Log::warning('Sync gagal setelah reset peserta [' . $method . ']: ' . $e->getMessage());
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    \Log::error('Sync reset peserta gagal: ' . $e->getMessage());
                }
            });
        } catch (\Throwable $e) {
            \Log::error('Gagal register sync reset peserta: ' . $e->getMessage());
        }

        $modeLabel = [
            'scores_only' => 'Hapus nilai user',
            'users_only'  => 'Hapus user role user',
            'all'         => 'Hapus nilai beserta usernya',
        ][$mode];

        return response()->json([
            'success' => true,
            'message' => $modeLabel . ' berhasil diproses.',
            'data'    => $result,
        ]);
    }

    public function addBonus(Request $request)
    {
        $request->validate([
            'ikan_id'    => 'required|exists:ikans,id',
            'bonus_type' => 'required|string|exists:bonus_point_types,slug',
        ]);
        $type   = \App\Models\BonusPointType::where('slug', $request->bonus_type)->first();
        $points = ($type && $type->adds_point) ? (int) $type->point_value : 0;
        $label  = $type ? $type->name : $request->bonus_type;

        $exists = \App\Models\IkanBonusPoint::where('ikan_id', $request->ikan_id)
            ->where('bonus_type', $request->bonus_type)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Bonus "' . $label . '" sudah diberikan ke ikan ini.',
            ], 409);
        }

        \App\Models\IkanBonusPoint::create([
            'ikan_id'    => $request->ikan_id,
            'bonus_type' => $request->bonus_type,
            'points'     => 100,
            'added_by'   => auth()->id(),
        ]);

        $ikan = Ikan::with('bonusPoints')->find($request->ikan_id);

        if ($ikan && $ikan->peserta && $ikan->peserta->user_id) {
            \Cache::forget('user_results_' . $ikan->peserta->user_id);
        }

        $sync = $this->sheetsSync;

        try {
            app()->terminating(function () use ($sync) {
                try {
                    if (!$sync->isReady()) return;

                    try { $sync->syncNilaiJuri(); } catch (\Throwable $e) { \Log::error('Async-sync NilaiJuri (add bonus): ' . $e->getMessage()); }
                    try { $sync->syncMvp(); } catch (\Throwable $e) { \Log::error('Async-sync MVP (add bonus): ' . $e->getMessage()); }
                    try { $sync->syncHasilJuri(); } catch (\Throwable $e) { \Log::error('Async-sync HasilJuri (add bonus): ' . $e->getMessage()); }
                } catch (\Throwable $e) {
                    \Log::error('Async-sync outer add bonus: ' . $e->getMessage());
                }
            });
        } catch (\Throwable $e) {
            \Log::error('Gagal register async add bonus: ' . $e->getMessage());
        }

        return response()->json([
            'success'     => true,
            'message'     => 'Bonus "' . $label . '" (+100 rank point) berhasil ditambahkan.',
            'ikan_id'     => (int) $request->ikan_id,
            'bonus_type'  => $request->bonus_type,
            'bonus_label' => $label,
            'bonus_list'  => $ikan ? $ikan->bonusPoints->pluck('bonus_type')->toArray() : [],
            'total_bonus' => $ikan ? (int) $ikan->bonusPoints->sum('points') : 0,
        ]);
    }

    public function removeBonus(Request $request)
    {
        $request->validate([
            'ikan_id'    => 'required|exists:ikans,id',
            'bonus_type' => 'required|string|exists:bonus_point_types,slug',
        ]);
        $type   = \App\Models\BonusPointType::where('slug', $request->bonus_type)->first();
        $points = ($type && $type->adds_point) ? (int) $type->point_value : 0;
        $label  = $type ? $type->name : $request->bonus_type;

        $bonus = \App\Models\IkanBonusPoint::where('ikan_id', $request->ikan_id)
            ->where('bonus_type', $request->bonus_type)
            ->first();

        if (!$bonus) {
            return response()->json([
                'success' => false,
                'message' => 'Bonus tidak ditemukan.',
            ], 404);
        }

        $bonus->delete();

        $ikan = Ikan::with('bonusPoints')->find($request->ikan_id);

        if ($ikan && $ikan->peserta && $ikan->peserta->user_id) {
            \Cache::forget('user_results_' . $ikan->peserta->user_id);
        }

        $sync = $this->sheetsSync;

        try {
            app()->terminating(function () use ($sync) {
                try {
                    if (!$sync->isReady()) return;

                    try { $sync->syncNilaiJuri(); } catch (\Throwable $e) { \Log::error('Async-sync NilaiJuri (remove bonus): ' . $e->getMessage()); }
                    try { $sync->syncMvp(); } catch (\Throwable $e) { \Log::error('Async-sync MVP (remove bonus): ' . $e->getMessage()); }
                    try { $sync->syncHasilJuri(); } catch (\Throwable $e) { \Log::error('Async-sync HasilJuri (remove bonus): ' . $e->getMessage()); }
                } catch (\Throwable $e) {
                    \Log::error('Async-sync outer remove bonus: ' . $e->getMessage());
                }
            });
        } catch (\Throwable $e) {
            \Log::error('Gagal register async remove bonus: ' . $e->getMessage());
        }

        return response()->json([
            'success'     => true,
            'message'     => 'Bonus "' . $label . '" berhasil dihapus.',
            'ikan_id'     => (int) $request->ikan_id,
            'bonus_type'  => $request->bonus_type,
            'bonus_label' => $label,
            'bonus_list'  => $ikan ? $ikan->bonusPoints->pluck('bonus_type')->toArray() : [],
            'total_bonus' => $ikan ? (int) $ikan->bonusPoints->sum('points') : 0,
        ]);
    }

    public function bonusTypeIndex()
    {
        return response()->json([
            'success' => true,
            'types'   => \App\Models\BonusPointType::orderBy('sort_order')->orderBy('id')->get()
                ->map(fn ($t) => [
                    'id' => $t->id, 'name' => $t->name, 'slug' => $t->slug,
                    'adds_point' => (bool) $t->adds_point, 'point_value' => (int) $t->point_value,
                    'is_system' => (bool) $t->is_system, 'icon' => $t->icon ?: 'fa-star',
                ])->values(),
        ]);
    }

    public function bonusTypeStore(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'adds_point'  => 'required|boolean',
            'point_value' => 'nullable|integer|min:0|max:100000',
        ]);
        $slug = \Illuminate\Support\Str::slug($data['name'], '_');
        if ($slug === '') $slug = 'bonus_' . time();
        if (\App\Models\BonusPointType::where('slug', $slug)->exists()) {
            return response()->json(['success' => false, 'message' => 'Nama bonus sudah ada.'], 409);
        }
        $adds = (bool) $data['adds_point'];
        $type = \App\Models\BonusPointType::create([
            'name'        => strtoupper(trim($data['name'])),
            'slug'        => $slug,
            'adds_point'  => $adds,
            'point_value' => $adds ? (int) ($data['point_value'] ?? 100) : 0,
            'sort_order'  => (int) (\App\Models\BonusPointType::max('sort_order') + 1),
            'is_system'   => false,
            'icon'        => 'fa-star',
        ]);
        return response()->json(['success' => true, 'type' => $type]);
    }

    public function bonusTypeDestroy($id)
    {
        $type = \App\Models\BonusPointType::find($id);
        if (!$type) return response()->json(['success' => false, 'message' => 'Jenis bonus tidak ditemukan.'], 404);
        if ($type->is_system) return response()->json(['success' => false, 'message' => 'Jenis bonus bawaan tidak bisa dihapus.'], 422);
        \App\Models\IkanBonusPoint::where('bonus_type', $type->slug)->delete(); // hapus pemberian terkait
        $type->delete();
        return response()->json(['success' => true]);
    }

    public function bonusTypeUpdate(Request $request, $id)
    {
        $type = \App\Models\BonusPointType::find($id);
        if (!$type) return response()->json(['success' => false, 'message' => 'Jenis bonus tidak ditemukan.'], 404);

        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'adds_point'  => 'required|boolean',
            'point_value' => 'nullable|integer|min:0|max:100000',
        ]);
        $adds = (bool) $data['adds_point'];
        $type->name        = strtoupper(trim($data['name']));
        $type->adds_point  = $adds;
        $type->point_value = $adds ? (int) ($data['point_value'] ?? 100) : 0;
        $type->save(); // slug TIDAK diubah → pemberian bonus lama tetap valid

        // Selaraskan besar point pada pemberian yang sudah ada (mis. diedit dari 100 -> 50, atau jadi nama-saja 0)
        \App\Models\IkanBonusPoint::where('bonus_type', $type->slug)->update(['points' => $type->point_value]);

        return response()->json(['success' => true, 'type' => $type]);
    }

        /* ═══════════════════════════════════════════
        NOMINASI — ADMIN SUBMIT
        Admin bisa nominasi tank kapan saja, tanpa restriction "1 batch" milik juri.
        ═══════════════════════════════════════════ */
        public function submitAdminNominasi(Request $request)
        {
            $ikanIds = $request->json('ikan_ids');
            $defects = $request->json('defects') ?? [];

            if (!is_array($ikanIds) || count($ikanIds) === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pilih minimal 1 tank untuk dinominasikan.',
                ], 422);
            }

            $ikans = Ikan::whereIn('id', $ikanIds)
                ->whereNotNull('nomor_tank')
                ->get();

            $ikanIds = collect($ikanIds)
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->unique()
                ->values()
                ->toArray();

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

                        // Hapus kata lama dari data yang mungkin masih tersimpan di browser/cache.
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

            if ($ikans->count() !== count($ikanIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Beberapa tank tidak ditemukan atau belum memiliki nomor tank.',
                ], 422);
            }

            $created = 0;
            $skipped = [];

            foreach ($ikanIds as $ikanId) {
                // Skip jika admin SUDAH punya record pending/approved untuk ikan ini (bukan late_addition)
                $exists = Nominasi::where('juri_id', auth()->id())
                    ->where('ikan_id', $ikanId)
                    ->whereIn('status', ['pending', 'approved'])
                    ->where('is_late_addition', false)
                    ->exists();

                if ($exists) {
                    $skipped[] = $ikanId;
                    continue;
                }

                // Hapus record rejected lama dari admin yang sama agar bisa resubmit
                Nominasi::where('juri_id', auth()->id())
                    ->where('ikan_id', $ikanId)
                    ->where('status', 'rejected')
                    ->where('is_late_addition', false)
                    ->delete();

                $payload = [
                    'juri_id'          => auth()->id(),
                    'ikan_id'          => $ikanId,
                    'status'           => 'pending',
                    'is_late_addition' => false,
                ];

                $d = $defects[(string) $ikanId] ?? $defects[$ikanId] ?? null;

                if (is_array($d)) {
                    $payload['raw_head_penalty']    = $normalizeDefectArray($d['raw_head_penalty'] ?? ['0']);
                    $payload['raw_face_penalty']    = $normalizeDefectArray($d['raw_face_penalty'] ?? ['0']);
                    $payload['raw_body_penalty']    = $normalizeDefectArray($d['raw_body_penalty'] ?? ['0']);
                    $payload['raw_finnage_penalty'] = $normalizeDefectArray($d['raw_finnage_penalty'] ?? ['0']);
                }

                Nominasi::create($payload);
                $created++;
            }

            if ($created > 0) {
                try {
                    $sync = $this->sheetsSync;

                    app()->terminating(function () use ($sync) {
                        if (!$sync->isReady()) return;

                        try { $sync->syncSemuaNominasi(); } catch (\Exception $e) { \Log::warning('Async-sync SemuaNominasi (admin submit nominasi): ' . $e->getMessage()); }
                        try { $sync->syncSemuaPilNom(); } catch (\Exception $e) { \Log::warning('Async-sync SemuaPilNom (admin submit nominasi): ' . $e->getMessage()); }
                        try { $sync->syncHasilNominasi(); } catch (\Exception $e) { \Log::warning('Async-sync HasilNominasi (admin submit nominasi): ' . $e->getMessage()); }
                        try { $sync->syncNominasiFix(); } catch (\Exception $e) { \Log::warning('Async-sync NominasiFix (admin submit nominasi): ' . $e->getMessage()); }
                    });

                } catch (\Exception $e) {
                    \Log::warning('Auto-sync nominasi gagal (admin submit nominasi): ' . $e->getMessage());
                }
            }

            $msg = $created . ' nominasi terkirim.';
            if (count($skipped) > 0) {
                $msg .= ' (' . count($skipped) . ' sudah ada di nominasi aktif, dilewati.)';
            }

            return response()->json([
                'success' => true,
                'message' => $msg,
                'count'   => $created,
                'skipped' => count($skipped),
            ]);
        }

        /* ═══════════════════════════════════════════
    ADMIN NOMINASI — TANK YANG BELUM PERNAH DINOMINASIKAN
    Mengembalikan tank yang:
    - Sudah punya nomor_tank
    - BELUM PERNAH masuk tabel nominasis (status apa pun:
        pending / approved / rejected) oleh siapa pun
    ═══════════════════════════════════════════ */
    public function getTanksTersediaUntukNominasi()
    {
        // Kumpulkan semua ikan_id yang pernah muncul di nominasis (status apa pun)
        $ikanIdsTerpakai = \App\Models\Nominasi::distinct()
            ->pluck('ikan_id')
            ->toArray();

        $tanks = \App\Models\Ikan::whereNotNull('nomor_tank')
            ->whereNotIn('id', $ikanIdsTerpakai)
            ->with('peserta')
            ->orderBy('nomor_tank')
            ->get()
            ->map(function ($ikan) {
                return [
                    'id'             => $ikan->id,
                    'nomor_tank'     => $ikan->nomor_tank,
                    'kategori'       => $ikan->kategori,
                    'kelas'          => $ikan->kelas,
                    'nama_peserta'   => $ikan->nama_peserta ?? 'Unknown',
                    'detail_anggota' => $ikan->peserta->detail_anggota ?? '—',
                ];
            });

        $kategoris = $tanks->pluck('kategori')->unique()->sort()->values();
        $kelass    = $tanks->pluck('kelas')->filter()->unique()->sort()->values();

        return response()->json([
            'tanks'     => $tanks,
            'kategoris' => $kategoris,
            'kelass'    => $kelass,
        ]);
    }

    public function getPesertaByUser(Request $request)
    {
        $request->validate(['user_id' => 'required|exists:users,id']);
        
        $peserta = Peserta::where('user_id', $request->user_id)->first();

        if ($peserta) {
            return response()->json([
                'found' => true,
                'jenis_keanggotaan' => $peserta->jenis_keanggotaan,
                'detail_anggota' => $peserta->detail_anggota,
            ]);
        }

        return response()->json(['found' => false]);
    }

    /* ═══════════════════════════════════════════
    DETAIL RIWAYAT PESERTA PER USER
    ═══════════════════════════════════════════ */
    public function getUserPesertaDetail(Request $request)
    {
        $request->validate(['user_id' => 'required|exists:users,id']);

        $user    = User::find($request->user_id);
        $peserta = Peserta::where('user_id', $request->user_id)->first();

        $currentProfile = null;
        $ikansList      = [];
        $uniqueCombos   = [];

        if ($peserta) {
            $currentProfile = [
                'nama_peserta'      => $peserta->nama_peserta,
                'jenis_keanggotaan' => $peserta->jenis_keanggotaan,
                'detail_anggota'    => $peserta->detail_anggota,
                'is_mvp_submitted'  => (bool) $peserta->is_mvp_submitted,
                'updated_at'        => $peserta->updated_at
                    ? $peserta->updated_at->format('d M Y H:i')
                    : null,
            ];

            $rawIkans = $peserta->ikans()->orderBy('created_at', 'desc')->get();
            $comboMap = [];

            foreach ($rawIkans as $ikan) {
                $ikansList[] = [
                    'id'                => $ikan->id,
                    'nama_peserta'      => $ikan->nama_peserta ?? '-',
                    'jenis_keanggotaan' => $ikan->jenis_keanggotaan ?? '-',
                    'detail_anggota'    => $ikan->detail_anggota ?? '-',
                    'kategori'          => $ikan->kategori ?? '-',
                    'kelas'             => $ikan->kelas ?? '-',
                    'nomor_tank'        => $ikan->nomor_tank,
                    'dibuat_oleh'       => $ikan->dibuat_oleh ?? 'user',
                    'is_mvp'            => (bool) $ikan->is_mvp,
                    'created_at'        => $ikan->created_at
                        ? $ikan->created_at->format('d M Y H:i')
                        : '-',
                ];

                // Hitung kombinasi unik (nama + jenis + asal)
                $key = ($ikan->nama_peserta ?? '') . '|'
                    . ($ikan->jenis_keanggotaan ?? '') . '|'
                    . ($ikan->detail_anggota ?? '');

                if (!isset($comboMap[$key])) {
                    $comboMap[$key] = [
                        'nama_peserta'      => $ikan->nama_peserta ?? '-',
                        'jenis_keanggotaan' => $ikan->jenis_keanggotaan ?? '-',
                        'detail_anggota'    => $ikan->detail_anggota ?? '-',
                        'count'             => 0,
                    ];
                }
                $comboMap[$key]['count']++;
            }

            $uniqueCombos = array_values($comboMap);
        }

        return response()->json([
            'user' => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role ?? 'user',
            ],
            'has_peserta'         => $peserta !== null,
            'current_profile'     => $currentProfile,
            'unique_combinations' => $uniqueCombos,
            'ikans'               => $ikansList,
            'total_ikan'          => count($ikansList),
        ]);
    }

    public function updatePesertaData(Request $request)
    {
        $request->validate([
            'user_id'           => 'required|exists:users,id',
            'nama_peserta'      => 'required|string|max:255',
            'jenis_keanggotaan' => 'required|in:perorangan,team',
            'detail_anggota'    => 'required|string|max:255',
        ]);

        $peserta = Peserta::firstOrCreate(
            ['user_id' => $request->user_id],
            [
                'nama_peserta'      => $request->nama_peserta,
                'jenis_keanggotaan' => 'perorangan',
                'detail_anggota'    => '-',
            ]
        );

        $peserta->nama_peserta      = $request->nama_peserta;
        $peserta->jenis_keanggotaan = $request->jenis_keanggotaan;
        $peserta->detail_anggota    = $request->detail_anggota;
        $peserta->save();

        return response()->json([
            'success' => true,
            'message' => 'Data peserta <strong>' . e($request->nama_peserta) . '</strong> berhasil disimpan.',
        ]);
    }

        /* ═══════════════════════════════════════════
       PENGATURAN RANGE NOMOR UNDIAN
       ═══════════════════════════════════════════ */
    public function getTankRange()
    {
        $ranges = json_decode(\DB::table('settings')->where('key', 'tank_class_ranges')->value('value'), true);
        
        // Format baru: hanya berisi sub-rentang per kategori, tanpa min/max level kelas
        // Contoh: {"A": {"kategori": {"Cencu": {"min":1,"max":30}}}, "B": {"kategori": {"Chginwa": {"min":5,"max":15}}}}
        if (!$ranges) {
            $ranges = [];
        }
        
        return response()->json($ranges);
    }

    public function setTankRange(Request $request)
    {

    $ranges = json_decode($request->ranges, true);

    // ★ Jika array kosong = reset semua, langsung simpan tanpa validasi
    if (is_array($ranges) && empty($ranges)) {
        // ★ Reset sub-rentang per kategori/kelas → benar-benar kosongkan tank_class_ranges
        \DB::table('settings')->updateOrInsert(
            ['key' => 'tank_class_ranges'],
            ['value' => json_encode([]), 'updated_at' => now()]
        );

        try { if ($this->sheetsSync->isReady()) $this->sheetsSync->syncPlotingTank(); } catch (\Exception $e) { \Log::warning('Sheets sync ploting gagal (reset rentang): ' . $e->getMessage()); }

        return response()->json(['success' => true, 'message' => 'Semua sub-rentang per kategori/kelas berhasil dihapus. Ikan memakai Rentang Global.']);
    }

    if (!$ranges || !is_array($ranges)) {
            return response()->json([
                'success' => false,
                'message' => 'Format data tidak valid.'
            ], 422);
        }

        $globalMin = (int) (\DB::table('settings')->where('key', 'tank_range_min')->value('value') ?? 1);
        $globalMax = (int) (\DB::table('settings')->where('key', 'tank_range_max')->value('value') ?? 1000);

        $allRanges = [];
        foreach ($ranges as $kelas => $data) {
            if (isset($data['min'])) unset($ranges[$kelas]['min']);
            if (isset($data['max'])) unset($ranges[$kelas]['max']);

            $kategori = isset($data['kategori']) && is_array($data['kategori']) ? $data['kategori'] : [];

            foreach ($kategori as $katName => $katData) {
                $katMin = (int) ($katData['min'] ?? 0);
                $katMax = (int) ($katData['max'] ?? 0);

                if ($katMin < 1 || $katMax < 1 || $katMax < $katMin) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Sub-rentang "' . $katName . '" di Kelas ' . $kelas . ' tidak valid (min harus ≥ 1 dan max ≥ min).'
                    ], 422);
                }

                if ($katMin < $globalMin || $katMax > $globalMax) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Sub-rentang "' . $katName . '" (' . $katMin . '–' . $katMax . ') harus berada dalam Rentang Global (' . $globalMin . '–' . $globalMax . ').'
                    ], 422);
                }

                $allRanges[] = [
                    'kelas'   => $kelas,
                    'kategori' => $katName,
                    'min'     => $katMin,
                    'max'     => $katMax,
                ];
            }
        }

        // ── Validasi: Semua rentang tidak boleh menyentuh batas rentang lain ──
        $count = count($allRanges);
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $a = $allRanges[$i];
                $b = $allRanges[$j];

                // Skip hanya jika kelas DAN kategori sama persis (diri sendiri)
                if ($a['kelas'] === $b['kelas'] && $a['kategori'] === $b['kategori']) continue;

                $strictlyInside = ($a['min'] > $b['min'] && $a['max'] < $b['max'])
                              || ($b['min'] > $a['min'] && $b['max'] < $a['max']);
                $strictlyOutside = ($a['max'] < $b['min']) || ($a['min'] > $b['max']);

                if (!$strictlyInside && !$strictlyOutside) {
                    $labelA = in_array($a['kelas'], \App\Helpers\Taxonomy::noKelasNames()) ? $a['kelas'] : 'Kelas ' . $a['kelas'];
                    $labelB = in_array($b['kelas'], \App\Helpers\Taxonomy::noKelasNames()) ? $b['kelas'] : 'Kelas ' . $b['kelas'];
                    $msg = "Rentang <b>{$a['kategori']}</b> di {$labelA} ({$a['min']}–{$a['max']}) menyentuh/melewati batas rentang <b>{$b['kategori']}</b> di {$labelB} ({$b['min']}–{$b['max']}). Pastikan rentang ketat di dalam atau sepenuhnya di luar rentang yang sudah ada.";
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
            }
        }

        \DB::table('settings')->updateOrInsert(
            ['key' => 'tank_class_ranges'],
            ['value' => json_encode($ranges), 'updated_at' => now()]
        );

        // ★ AUTO-SYNC PLOTING TANK
        try {
            if ($this->sheetsSync->isReady()) {
                $this->sheetsSync->syncPlotingTank();
            }
        } catch (\Exception $e) {
            \Log::warning('Sheets sync ploting gagal: ' . $e->getMessage());
        }

        return response()->json(['success' => true, 'message' => 'Pengaturan sub-rentang nomor berhasil disimpan.']);
    }

    public function resetTankNumbers(Request $request)
    {
        $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        $resetAt = now();

        \DB::transaction(function () use ($request, $resetAt) {
            // HANYA kosongkan nomor tank. Data ikan, scoring, bonus, dan nominasi tetap aman.
            \App\Models\Ikan::query()->update([
                'nomor_tank' => null,
                'updated_at' => $resetAt,
            ]);

            // Simpan info reset agar halaman user/juri bisa tahu data tank baru perlu dimuat ulang.
            \DB::table('settings')->updateOrInsert(
                ['key' => 'tank_reset_info'],
                [
                    'value' => json_encode([
                        'reason'   => $request->reason,
                        'reset_at' => $resetAt->toDateTimeString(),
                    ]),
                    'updated_at' => $resetAt,
                ]
            );
        });

        // Sync spreadsheet dijalankan SETELAH response dikirim,
        // supaya reset di browser tidak terasa lama.
        $sync = $this->sheetsSync;

        try {
            app()->terminating(function () use ($sync) {
                try {
                    if (!$sync->isReady()) return;

                    try { $sync->syncSemuaPeserta(); } catch (\Throwable $e) { \Log::error('Async-sync SemuaPeserta reset tank: ' . $e->getMessage()); }
                    try { $sync->syncPlotingTank();  } catch (\Throwable $e) { \Log::error('Async-sync PlotingTank reset tank: ' . $e->getMessage()); }
                    try { $sync->syncSemuaNominasi(); } catch (\Throwable $e) { \Log::error('Async-sync SemuaNominasi reset tank: ' . $e->getMessage()); }
                    try { $sync->syncSemuaPilNom(); } catch (\Throwable $e) { \Log::error('Async-sync SemuaPilNom reset tank: ' . $e->getMessage()); }
                    try { $sync->syncHasilJuri(); } catch (\Throwable $e) { \Log::error('Async-sync HasilJuri reset tank: ' . $e->getMessage()); }
                } catch (\Throwable $e) {
                    \Log::error('Async-sync outer reset tank: ' . $e->getMessage());
                }
            });
        } catch (\Throwable $e) {
            \Log::error('Gagal register async reset tank sync: ' . $e->getMessage());
        }

        return response()->json([
            'success'  => true,
            'message'  => 'Semua nomor tank berhasil direset. Sync spreadsheet berjalan di background.',
            'reset_at' => $resetAt->toDateTimeString(),
        ]);
    }

    /* ═══════════════════════════════════════════
    RENTANG GLOBAL (FALLBACK)
    ═══════════════════════════════════════════ */
    public function getTankRangeGlobal()
    {
        $min = (int) (\DB::table('settings')->where('key', 'tank_range_min')->value('value') ?? 1);
        $max = (int) (\DB::table('settings')->where('key', 'tank_range_max')->value('value') ?? 1000);
        
        return response()->json(['min' => $min, 'max' => $max]);
    }

    public function setTankRangeGlobal(Request $request)
    {
        $request->validate([
            'min' => 'required|integer|min:1',
            'max' => 'required|integer|min:1|gte:min',
        ]);

        $newMin = (int) $request->min;
        $newMax = (int) $request->max;

        // ═══════════════════════════════════════════════
        // ★ VALIDASI BARU: Cek apakah rentang global baru
        // masih bisa menampung SEMUA sub-rentang per kategori
        // yang sudah dikonfigurasi sebelumnya.
        // ═══════════════════════════════════════════════
        $classRanges = json_decode(
            \DB::table('settings')->where('key', 'tank_class_ranges')->value('value'),
            true
        );

        if (is_array($classRanges) && !empty($classRanges)) {
            $conflicts = [];
            $noKelasKategori = \App\Helpers\Taxonomy::noKelasNames();

            foreach ($classRanges as $kelas => $data) {
                if (!isset($data['kategori']) || !is_array($data['kategori'])) continue;

                foreach ($data['kategori'] as $katName => $katData) {
                    $katMin = (int) ($katData['min'] ?? 0);
                    $katMax = (int) ($katData['max'] ?? 0);
                    if ($katMin < 1 || $katMax < 1) continue;

                    // Sub-rentang harus berada di DALAM rentang global baru
                    if ($katMin < $newMin || $katMax > $newMax) {
                        $label = in_array($kelas, $noKelasKategori)
                            ? $kelas
                            : 'Kelas ' . $kelas;
                        $conflicts[] = '<b>' . e($katName) . '</b> di ' . $label
                                    . ' (' . $katMin . '–' . $katMax . ')';
                    }
                }
            }

            if (!empty($conflicts)) {
                $msg  = 'Rentang global baru <b>(' . $newMin . '–' . $newMax . ')</b> ';
                $msg .= 'tidak dapat menampung sub-rentang berikut:<br><br>';
                $msg .= '<div style="text-align:left;line-height:1.8;">';
                foreach ($conflicts as $c) {
                    $msg .= '• ' . $c . '<br>';
                }
                $msg .= '</div><br>';
                $msg .= 'Silakan perbesar rentang global, atau hapus / sesuaikan sub-rentang di atas terlebih dahulu.';

                return response()->json([
                    'success' => false,
                    'message' => $msg,
                ], 422);
            }
        }
        // ═══════════════════════════════════════════════
        // ★ AKHIR VALIDASI BARU
        // ═══════════════════════════════════════════════

        \DB::table('settings')->updateOrInsert(
            ['key' => 'tank_range_min'],
            ['value' => $request->min, 'updated_at' => now()]
        );

        \DB::table('settings')->updateOrInsert(
            ['key' => 'tank_range_max'],
            ['value' => $request->max, 'updated_at' => now()]
        );

        // ★ AUTO-SYNC PLOTING TANK
        try {
            if ($this->sheetsSync->isReady()) {
                $this->sheetsSync->syncPlotingTank();
            }
        } catch (\Exception $e) {
            \Log::warning('Sheets sync ploting gagal: ' . $e->getMessage());
        }

        return response()->json(['success' => true, 'message' => 'Rentang global berhasil diperbarui.']);
    }

    public function getMvpIkan()
    {
        $ikans = Ikan::where('is_mvp', true)->with('peserta')->orderBy('kategori')->orderBy('kelas')->get()->map(function($ikan) {
            return [
                'id' => $ikan->id,
                'nama_peserta' => $ikan->nama_peserta ?? '-',
                'detail_anggota' => $ikan->peserta->detail_anggota ?? '-',
                'kategori' => $ikan->kategori,
                'kelas' => $ikan->kelas,
                'nomor_tank' => $ikan->nomor_tank ?? '-',
            ];
        });
        return response()->json($ikans);
    }

        public function getMvpIkanData()
    {
        $mvpIkans = Ikan::where('is_mvp', true)
            ->whereHas('peserta', function ($q) {
                $q->where('is_mvp_submitted', true);
            })
            ->with(['peserta', 'bonusPoints'])
            ->get();

        // ★ BUILD RANKINGS CACHE per (kategori + kelas)
        $combos = $mvpIkans->map(function ($i) {
            return $i->kategori . '|' . ($i->kelas ?? '-');
        })->unique()->values();

        $rankCache = [];
        foreach ($combos as $combo) {
            [$kat, $kls] = explode('|', $combo, 2);
            $kls = ($kls === '-') ? null : $kls;

            $q = Ikan::where('is_locked', true)
                ->whereNotNull('nomor_tank')
                ->where('kategori', $kat)
                ->whereHas('scorings')
                ->with(['scorings', 'bonusPoints']);
            if ($kls !== null) $q->where('kelas', $kls);
            else                $q->whereNull('kelas');
            $pool = $q->get();

            $items = [];
            foreach ($pool as $pi) {
                $avgDetail = [];
                foreach ($pi->scorings as $s) {
                    if ($s->nilai_detail && is_array($s->nilai_detail)) {
                        foreach ($s->nilai_detail as $kt => $fields) {
                            if (!is_array($fields)) continue;
                            foreach ($fields as $fid => $val) {
                                if (!isset($avgDetail[$kt][$fid])) {
                                    $avgDetail[$kt][$fid] = ['sum' => 0, 'count' => 0];
                                }
                                $avgDetail[$kt][$fid]['sum']   += (float)($val ?? 0);
                                $avgDetail[$kt][$fid]['count']++;
                            }
                        }
                    }
                }
                $finalAvg = [];
                foreach ($avgDetail as $kt => $f) {
                    foreach ($f as $fid => $d) {
                        $finalAvg[$kt][$fid] = $d['count'] > 0 ? $d['sum'] / $d['count'] : 0;
                    }
                }
                $grandEdited  = $pi->scorings->first(function ($s) { return $s->edited_by_grand_juri; });
                $defectSource = $grandEdited ?: $pi->scorings->sortByDesc('updated_at')->first();
                $merged = [
                    'raw_head_penalty'    => ['0'],
                    'raw_face_penalty'    => ['0'],
                    'raw_body_penalty'    => ['0'],
                    'raw_finnage_penalty' => ['0'],
                ];
                if ($defectSource) {
                    $merged['raw_head_penalty']    = $defectSource->raw_head_penalty    ?: ['0'];
                    $merged['raw_face_penalty']    = $defectSource->raw_face_penalty    ?: ['0'];
                    $merged['raw_body_penalty']    = $defectSource->raw_body_penalty    ?: ['0'];
                    $merged['raw_finnage_penalty'] = $defectSource->raw_finnage_penalty ?: ['0'];
                }
                $items[] = [
                    'ikan_id'     => $pi->id,
                    'total_point' => (float) PointCalculator::hitungPoint($pi->kategori, $finalAvg, $merged),
                    'total_bonus' => (int) $pi->bonusPoints->sum('points'),
                ];
            }

            $ranked = PointCalculator::hitungRankPoints($items, 'total_point');
            $cache  = [];
            foreach ($ranked as $idx => $r) {
                $cache[$r['ikan_id']] = [
                    'rank_point' => $r['rank_point'],
                    'position'   => $idx + 1,
                ];
            }
            $rankCache[$combo] = $cache;
        }

        // ★ GROUP BY detail_anggota
        $grouped = $mvpIkans->groupBy(function ($ikan) {
            $key = trim($ikan->detail_anggota ?? '');
            return $key === '' ? '(Tanpa Kota/Team)' : $key;
        });

        $data = [];
        foreach ($grouped as $detailAnggota => $ikanList) {
            $totalTeamRankPoint = 0;
            $totalRankOnly      = 0;

            $ikanDetails = $ikanList->map(function ($ikan) use ($rankCache, &$totalTeamRankPoint, &$totalRankOnly) {
                $combo    = $ikan->kategori . '|' . ($ikan->kelas ?? '-');
                $rankInfo = $rankCache[$combo][$ikan->id] ?? ['rank_point' => 0, 'position' => 0];
                $rankPt   = (int) $rankInfo['rank_point'];
                $position = (int) $rankInfo['position'];
                $bonus    = (int) $ikan->bonusPoints->sum('points');
                $final    = $rankPt + $bonus;

                $totalRankOnly      += $rankPt;
                $totalTeamRankPoint += $final;

                return [
                    'ikan_id'          => $ikan->id,
                    'nama_peserta'     => $ikan->nama_peserta ?? '—',
                    'kategori'         => $ikan->kategori,
                    'kelas'            => $ikan->kelas,
                    'nomor_tank'       => $ikan->nomor_tank ?? '-',
                    'bonus_list'       => $ikan->bonusPoints->pluck('bonus_type')->toArray(),
                    'total_bonus'      => $bonus,
                    'rank_point'       => $rankPt,
                    'final_rank_point' => $final,
                    'position'         => $position,
                ];
            })->values()->toArray();

            $jumlahPeserta = $ikanList->pluck('nama_peserta')->unique()->count();

            $data[] = [
                'detail_anggota'        => $detailAnggota,
                'total_mvp'             => $ikanList->count(),
                'jumlah_peserta'        => $jumlahPeserta,
                'total_rank_only'       => $totalRankOnly,
                'total_team_rank_point' => $totalTeamRankPoint,
                'ikans'                 => $ikanDetails,
            ];
        }

        usort($data, function ($a, $b) {
            return strcmp($a['detail_anggota'], $b['detail_anggota']);
        });

        return response()->json($data);
    }

    public function toggleMvpRegistration()
    {
        $current = \DB::table('settings')->where('key', 'mvp_registration_open')->value('value');
        $newVal = ($current === '1') ? '0' : '1';

        \DB::table('settings')->updateOrInsert(
            ['key' => 'mvp_registration_open'],
            ['value' => $newVal, 'updated_at' => now()]
        );

        return response()->json([
            'success' => true,
            'is_open' => (bool) $newVal,
            'max_mvp' => $this->getRegistrationLimit('mvp_registration_max', 15),
            'message' => $newVal === '1'
                ? 'Pendaftaran MVP DIBUKA untuk user.'
                : 'Pendaftaran MVP DITUTUP untuk user.',
        ]);
    }

    public function toggleMvpFeature()
    {
        $current = \DB::table('settings')->where('key', 'mvp_feature_enabled')->value('value');
        $isEnabled = ($current === null) ? true : ($current === '1');
        $newVal = $isEnabled ? '0' : '1';

        \DB::table('settings')->updateOrInsert(
            ['key' => 'mvp_feature_enabled'],
            ['value' => $newVal, 'updated_at' => now()]
        );

        return response()->json([
            'success'         => true,
            'feature_enabled' => ($newVal === '1'),
            'message'         => $newVal === '1'
                ? 'Fitur MVP DIAKTIFKAN. Menu, pendaftaran, dan hasil MVP kembali tampil untuk user.'
                : 'Fitur MVP DINONAKTIFKAN. Menu, pendaftaran, dan hasil MVP disembunyikan dari user. Data ikan yang sudah ditandai tidak terhapus.',
        ]);
    }

    public function getMvpStatus()
    {
        $isOpen = (bool) (\DB::table('settings')->where('key', 'mvp_registration_open')->value('value') ?? false);

        return response()->json([
            'is_open' => $isOpen,
            'feature_enabled' => $this->isFeatureEnabled('mvp_feature_enabled'),
            'max_mvp' => $this->getRegistrationLimit('mvp_registration_max', 15),
        ]);
    }

    public function setMvpRegistrationMax(Request $request)
    {
        $request->validate([
            'max_mvp' => 'required|integer|min:1|max:9999',
        ]);

        $limit = (int) $request->max_mvp;
        $this->setRegistrationLimit('mvp_registration_max', $limit);

        return response()->json([
            'success' => true,
            'max_mvp' => $limit,
            'message' => 'Batas pendaftaran MVP berhasil diubah menjadi maksimal ' . $limit . ' ikan per user.',
        ]);
    }

    public function toggleTeamChampionRegistration()
    {
        $current = \DB::table('settings')->where('key', 'team_champion_registration_open')->value('value');
        $newVal = ($current === '1') ? '0' : '1';

        \DB::table('settings')->updateOrInsert(
            ['key' => 'team_champion_registration_open'],
            ['value' => $newVal, 'updated_at' => now()]
        );

        return response()->json([
            'success' => true,
            'is_open' => (bool) $newVal,
            'max_team_champion' => $this->getRegistrationLimit('team_champion_registration_max', 35),
            'message' => $newVal === '1'
                ? 'Pendaftaran Team Champion DIBUKA untuk user.'
                : 'Pendaftaran Team Champion DITUTUP untuk user.',
        ]);
    }

    public function getTeamChampionStatus()
    {
        $isOpen = (bool) (\DB::table('settings')->where('key', 'team_champion_registration_open')->value('value') ?? false);

        return response()->json([
            'is_open' => $isOpen,
            'feature_enabled' => $this->isFeatureEnabled('team_champion_feature_enabled'),
            'max_team_champion' => $this->getRegistrationLimit('team_champion_registration_max', 35),
        ]);
    }

    public function toggleTeamChampionFeature()
    {
        $current = \DB::table('settings')->where('key', 'team_champion_feature_enabled')->value('value');
        $isEnabled = ($current === null) ? true : ($current === '1');
        $newVal = $isEnabled ? '0' : '1';

        \DB::table('settings')->updateOrInsert(
            ['key' => 'team_champion_feature_enabled'],
            ['value' => $newVal, 'updated_at' => now()]
        );

        return response()->json([
            'success'         => true,
            'feature_enabled' => ($newVal === '1'),
            'message'         => $newVal === '1'
                ? 'Fitur Team Champion DIAKTIFKAN. Menu & pendaftaran kembali tampil untuk user.'
                : 'Fitur Team Champion DINONAKTIFKAN. Menu, pendaftaran, dan hasil Team Champion disembunyikan dari user. Data ikan yang sudah ditandai tidak terhapus.',
        ]);
    }

    public function setTeamChampionRegistrationMax(Request $request)
    {
        $request->validate([
            'max_team_champion' => 'required|integer|min:1|max:9999',
        ]);

        $limit = (int) $request->max_team_champion;
        $this->setRegistrationLimit('team_champion_registration_max', $limit);

        return response()->json([
            'success' => true,
            'max_team_champion' => $limit,
            'message' => 'Batas pendaftaran Team Champion berhasil diubah menjadi maksimal ' . $limit . ' ikan per user.',
        ]);
    }

    public function getTeamChampionIkan()
    {
        $ikans = Ikan::where('is_team_champion', true)
            ->with(['peserta', 'bonusPoints'])
            ->withCount('scorings')
            ->orderBy('detail_anggota')
            ->orderBy('kategori')
            ->orderBy('kelas')
            ->get()
            ->map(function ($ikan) {
                $submitted = (bool) optional($ikan->peserta)->is_team_champion_submitted;

                $isFinal = (bool) $ikan->is_locked
                    && $ikan->nomor_tank !== null
                    && (int) $ikan->scorings_count > 0;

                return [
                    'id' => $ikan->id,
                    'nama_peserta' => $ikan->nama_peserta ?? '-',
                    'detail_anggota' => $ikan->detail_anggota
                        ?? optional($ikan->peserta)->detail_anggota
                        ?? '-',
                    'kategori' => $ikan->kategori,
                    'kelas' => $ikan->kelas,
                    'nomor_tank' => $ikan->nomor_tank ?? '-',
                    'is_mvp' => (bool) $ikan->is_mvp,

                    'bonus_list' => $ikan->bonusPoints
                        ->pluck('bonus_type')
                        ->values()
                        ->all(),

                    'total_bonus' => (int) $ikan->bonusPoints->sum('points'),

                    'is_submitted' => $submitted,
                    'is_final' => $isFinal,

                    // Bonus hanya ditampilkan untuk data TC yang sudah dikirim
                    // dan sudah final/terkunci.
                    'can_manage_bonus' => $submitted && $isFinal,
                ];
            })
            ->values();

        return response()->json($ikans);
    }

    public function getTeamChampionSubmittedPeserta()
    {
        $pesertas = Peserta::where('is_team_champion_submitted', true)
            ->with(['user', 'ikans'])
            ->orderBy('nama_peserta')
            ->get()
            ->map(function ($p) {
                return [
                    'peserta_id' => $p->id,
                    'nama_peserta' => $p->nama_peserta,
                    'detail_anggota' => $p->detail_anggota ?? '-',
                    'email' => $p->user->email ?? '-',
                    'jumlah_team_champion' => $p->ikans->where('is_team_champion', true)->count(),
                    'jumlah_mvp' => $p->ikans->where('is_mvp', true)->count(),
                ];
            });

        return response()->json($pesertas);
    }

    public function unlockTeamChampionPeserta(Request $request)
    {
        $request->validate([
            'peserta_id' => 'required|exists:pesertas,id',
        ]);

        $peserta = Peserta::find($request->peserta_id);

        if (!$peserta->is_team_champion_submitted) {
            return response()->json([
                'success' => false,
                'message' => 'Peserta ini belum mengirim data Team Champion.',
            ], 422);
        }

        $peserta->is_team_champion_submitted = false;

        // Saat Team Champion dibuka ulang, MVP juga dibuka ulang agar konsisten.
        $peserta->is_mvp_submitted = false;
        $peserta->save();

        return response()->json([
            'success' => true,
            'message' => 'Peserta "' . $peserta->nama_peserta . '" dapat kembali mengubah Team Champion.',
        ]);
    }

    public function deleteTeamChampionIkan(Request $request)
    {
        $request->validate([
            'ikan_id' => 'required|exists:ikans,id',
        ]);

        $ikan = Ikan::find($request->ikan_id);

        if (!$ikan->is_team_champion) {
            return response()->json([
                'success' => false,
                'message' => 'Ikan ini tidak terdaftar sebagai Team Champion.',
            ], 422);
        }

        $ikan->is_team_champion = false;

        // MVP dan Team Champion dipilih secara terpisah pada panel user.
        // Jangan menghapus status MVP saat Team Champion dicabut.
        $ikan->save();

        return response()->json([
            'success' => true,
            'message' => 'Ikan berhasil dihapus dari Team Champion.',
        ]);
    }

    public function toggleUndianRegistration()
    {
        $current = \DB::table('settings')->where('key', 'undian_registration_open')->value('value');
        $newVal = ($current === '1') ? '0' : '1';
        
        \DB::table('settings')->updateOrInsert(
            ['key' => 'undian_registration_open'],
            ['value' => $newVal, 'updated_at' => now()]
        );

        return response()->json([
            'success' => true, 
            'is_open' => (bool)$newVal,
            'message' => $newVal === '1' ? 'Mesin Undian DIBUKA untuk user.' : 'Mesin Undian DITUTUP untuk user.'
        ]);
    }

    public function toggleProfilLock()
    {
        $current = \DB::table('settings')->where('key', 'profil_locked')->value('value');
        $newVal = ($current === '1') ? '0' : '1';
        \DB::table('settings')->updateOrInsert(
            ['key' => 'profil_locked'],
            ['value' => $newVal, 'updated_at' => now()]
        );
        return response()->json([
            'success' => true,
            'locked'  => ($newVal === '1'),
            'message' => $newVal === '1' ? 'Profil Peserta DIKUNCI untuk user.' : 'Profil Peserta DIBUKA untuk user.'
        ]);
    }

    public function getProfilLockStatus()
    {
        return response()->json([
            'locked' => \DB::table('settings')->where('key', 'profil_locked')->value('value') === '1',
        ]);
    }

    public function toggleFotoReplace()
    {
        $current = \DB::table('settings')->where('key', 'foto_page_unlocked')->value('value');
        $newVal  = ($current === '1') ? '0' : '1';

        \DB::table('settings')->updateOrInsert(
            ['key' => 'foto_page_unlocked'],
            ['value' => $newVal, 'updated_at' => now()]
        );

        return response()->json([
            'success'            => true,
            'foto_page_unlocked' => ($newVal === '1'),
            'message'            => $newVal === '1'
                ? 'Halaman Foto Ikan DIBUKA. Juri dapat mengupload foto ikan yang sudah disetujui.'
                : 'Halaman Foto Ikan DIKUNCI. Panel foto di dashboard juri ditutup (overlay).',
        ]);
    }

    public function getFotoReplaceStatus()
    {
        $raw    = \DB::table('settings')->where('key', 'foto_replace_juri_target')->value('value') ?: 'all';
        if ($raw === 'all' || $raw === '') {
            $target = 'all';
        } else {
            $decoded = json_decode($raw, true);
            $target  = is_array($decoded) ? array_map('intval', $decoded) : [(int) $raw]; // kompat single-id lama
        }
        $juris = \App\Models\User::where('role', 'juri')->orderBy('name')->get(['id', 'name']);

        return response()->json([
            'replace_allowed'    => \DB::table('settings')->where('key', 'foto_replace_allowed')->value('value') === '1',
            'foto_page_unlocked' => \DB::table('settings')->where('key', 'foto_page_unlocked')->value('value') === '1',
            'juri_target'        => $target, // 'all' atau array id juri
            'juris'              => $juris,
        ]);
    }

    // ★ FITUR ISI NILAI ACAK (juri) — persetujuan admin
    public function toggleRandomFill()
    {
        $current = \DB::table('settings')->where('key', 'juri_random_fill_enabled')->value('value');
        $newVal  = ($current === '1') ? '0' : '1';

        \DB::table('settings')->updateOrInsert(
            ['key' => 'juri_random_fill_enabled'],
            ['value' => $newVal, 'updated_at' => now()]
        );

        return response()->json([
            'success'             => true,
            'random_fill_enabled' => ($newVal === '1'),
            'message'             => $newVal === '1'
                ? 'Fitur Isi Nilai Acak DIAKTIFKAN. Tombol "Isi Acak" muncul di Form Penilaian juri.'
                : 'Fitur Isi Nilai Acak DINONAKTIFKAN. Tombol "Isi Acak" disembunyikan dari juri.',
        ]);
    }

    public function getRandomFillStatus()
    {
        return response()->json([
            'random_fill_enabled' => \DB::table('settings')->where('key', 'juri_random_fill_enabled')->value('value') === '1',
        ]);
    }

    // ★ Simpan target juri ('all' atau array id) + opsi langsung aktif/nonaktif
    public function setFotoReplaceTarget(Request $request)
    {
        $request->validate([
            'juri_target' => 'required|string',
            'enable'      => 'nullable|boolean',
        ]);

        $raw = trim($request->juri_target);

        if ($raw === 'all') {
            $store = 'all';
            $label = 'Semua Juri';
        } else {
            $ids = collect(json_decode($raw, true) ?: [])
                ->map(fn($v) => (int) $v)->filter()->unique()->values();
            $validIds = \App\Models\User::whereIn('id', $ids)->where('role', 'juri')->pluck('id')->values();
            if ($validIds->isEmpty()) {
                return response()->json(['success' => false, 'message' => 'Pilih minimal satu juri yang valid.'], 422);
            }
            $store = $validIds->toJson(); // contoh: "[3,5]"
            $label = \App\Models\User::whereIn('id', $validIds)->orderBy('name')->pluck('name')->implode(', ');
        }

        \DB::table('settings')->updateOrInsert(
            ['key' => 'foto_replace_juri_target'],
            ['value' => $store, 'updated_at' => now()]
        );

        if ($request->has('enable')) {
            \DB::table('settings')->updateOrInsert(
                ['key' => 'foto_replace_allowed'],
                ['value' => $request->boolean('enable') ? '1' : '0', 'updated_at' => now()]
            );
        }

        return response()->json([
            'success'         => true,
            'juri_target'     => $store === 'all' ? 'all' : json_decode($store, true),
            'replace_allowed' => \DB::table('settings')->where('key', 'foto_replace_allowed')->value('value') === '1',
            'message'         => 'Izin ganti foto diaktifkan untuk: ' . $label . '.',
        ]);
    }

public function getIkanFotos($id)
    {
        $ikan = Ikan::with('fotos')->find($id);
        if (!$ikan) {
            return response()->json(['success' => false, 'message' => 'Ikan tidak ditemukan.'], 404);
        }

        $maxBytes = 3 * 1024 * 1024;
        $used = (int) $ikan->fotos->sum('size');

        $fotos = $ikan->fotos->map(function ($f) {
            return [
                'id'   => $f->id,
                'url'  => route('foto.ikan', ['foto' => $f->id]) . '?v=' . time(),
                'size' => (int) $f->size,
            ];
        })->values();

        return response()->json([
            'success'    => true,
            'fotos'      => $fotos,
            'count'      => $fotos->count(),
            'used_bytes' => $used,
            'max_bytes'  => $maxBytes,
        ]);
    }

    public function deleteFoto(Request $request)
    {
        $request->validate(['foto_id' => 'required|exists:ikan_fotos,id']);

        $foto = \App\Models\IkanFoto::find($request->foto_id);
        if (!$foto) {
            return response()->json(['success' => false, 'message' => 'Foto tidak ditemukan.'], 404);
        }

        if (\Storage::disk('public')->exists($foto->path)) {
            \Storage::disk('public')->delete($foto->path);
        }
        $foto->delete();

        return response()->json(['success' => true, 'message' => 'Foto berhasil dihapus.']);
    }

    // ★ GALERI FOTO — semua ikan yang punya foto (read-only untuk admin)
    public function getAllFotos()
    {
        $ikans = Ikan::has('fotos')
            ->with(['fotos' => function ($q) { $q->orderBy('id'); }])
            ->orderByRaw('CAST(nomor_tank AS UNSIGNED) ASC')
            ->get();

        // Peta id pengupload -> nama (hindari N+1)
        $uploaderIds = $ikans->flatMap(fn($ikan) => $ikan->fotos->pluck('uploaded_by'))
            ->filter()->unique()->values();
        $uploaderNames = \App\Models\User::whereIn('id', $uploaderIds)->pluck('name', 'id');

        $items = $ikans->map(function ($ikan) use ($uploaderNames) {
            return [
                'ikan_id'      => $ikan->id,
                'nomor_tank'   => $ikan->nomor_tank,
                'kategori'     => $ikan->kategori,
                'kelas'        => $ikan->kelas,
                'nama_peserta' => $ikan->nama_peserta ?? '-',
                'foto_count'   => $ikan->fotos->count(),
                'total_size'   => (int) $ikan->fotos->sum('size'),
                'reupload_requested' => (bool) $ikan->foto_reupload_requested,
                'fotos'        => $ikan->fotos->map(function ($f) use ($uploaderNames) {
                    return [
                        'id'       => $f->id,
                        'url'      => route('foto.ikan', ['foto' => $f->id]) . '?v=' . ($f->updated_at ? $f->updated_at->timestamp : time()),
                        'size'     => (int) $f->size,
                        'role'     => $f->uploaded_role ?: 'lama',
                        'uploader' => $f->uploaded_by ? ($uploaderNames[$f->uploaded_by] ?? null) : null,
                    ];
                })->values(),
            ];
        });

        return response()->json([
            'success'    => true,
            'items'      => $items,
            'total_ikan' => $items->count(),
        ]);
    }

    // ★ Admin minta juri upload ulang (membuka kunci juri). value=0 untuk batal.
    public function requestReupload(Request $request)
    {
        $request->validate([
            'ikan_id' => 'required|exists:ikans,id',
            'value'   => 'nullable|boolean',
        ]);

        $ikan = Ikan::find($request->ikan_id);
        $val  = $request->has('value') ? (bool) $request->value : true;

        $ikan->foto_reupload_requested = $val;
        $ikan->save();

        return response()->json([
            'success'            => true,
            'reupload_requested' => $val,
            'message'            => $val
                ? 'Juri diminta mengunggah ulang foto Tank ' . $ikan->nomor_tank . '.'
                : 'Permintaan upload ulang Tank ' . $ikan->nomor_tank . ' dibatalkan.',
        ]);
    }

    // ★ Admin upload / ganti foto sendiri (tanpa kunci, role = admin).
    public function uploadFotoAdmin(Request $request)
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

        $maxBytes  = 3 * 1024 * 1024;
        $usedBytes = (int) $ikan->fotos->sum('size');
        if ($usedBytes >= $maxBytes) {
            return response()->json(['success' => false, 'message' => 'Batas total 3MB foto untuk tank ini sudah tercapai. Hapus foto lama dulu.'], 422);
        }

        [$path, $size] = $this->simpanFotoBaruAdmin($ikan, $request->file('foto'));

        if (($usedBytes + $size) > $maxBytes) {
            \Storage::disk('public')->delete($path);
            $sisaKb = round(($maxBytes - $usedBytes) / 1024);
            return response()->json(['success' => false, 'message' => 'Foto melebihi sisa kuota. Sisa ± ' . $sisaKb . ' KB.'], 422);
        }

        $ikan->fotos()->create([
            'path'          => $path,
            'size'          => $size,
            'uploaded_by'   => auth()->id(),
            'uploaded_role' => 'admin',
        ]);

        return response()->json(['success' => true, 'message' => 'Foto admin berhasil disimpan untuk Tank ' . $ikan->nomor_tank . '.']);
    }

    private function simpanFotoBaruAdmin(Ikan $ikan, $file): array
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

    public function getUndianStatus()
    {
        $isOpen = (bool)(\DB::table('settings')->where('key', 'undian_registration_open')->value('value') ?? true);
        return response()->json(['is_open' => $isOpen]);
    }

    public function deleteMvpIkan(Request $request)
    {
        $request->validate([
            'ikan_id' => 'required|exists:ikans,id',
        ]);

        $ikan = Ikan::find($request->ikan_id);

        // Cek apakah ikan benar-benar terdaftar MVP
        if (!$ikan->is_mvp) {
            return response()->json([
                'success' => false,
                'message' => 'Ikan ini tidak terdaftar sebagai MVP.'
            ], 422);
        }

        // Hanya hapus status MVP, data ikan & penilaian tetap aman
        $ikan->is_mvp = false;
        $ikan->save();

        return response()->json([
            'success' => true,
            'message' => 'Ikan berhasil dihapus dari pendaftaran MVP. Peserta dapat mendaftarkan ulang.'
        ]);
    }

        public function getMvpSubmittedPeserta()
    {
        $pesertas = \App\Models\Peserta::where('is_mvp_submitted', true)
            ->with(['user', 'ikans'])
            ->orderBy('nama_peserta')
            ->get()
            ->map(function ($p) {
                return [
                    'peserta_id'    => $p->id,
                    'nama_peserta'  => $p->nama_peserta,
                    'detail_anggota'=> $p->detail_anggota ?? '-',
                    'email'         => $p->user->email ?? '-',
                    'jumlah_mvp'    => $p->ikans->where('is_mvp', true)->count(),

                    // ★ MVP GELOMBANG: status gelombang & kuota tambahan
                    'mvp_submit_count' => (int) ($p->mvp_submit_count ?? 0),
                    'mvp_extra_quota'  => (int) ($p->mvp_extra_quota ?? 0),
                    'mvp_max_rounds'   => 1 + (int) ($p->mvp_extra_quota ?? 0),
                    'jumlah_pending'   => $p->ikans->where('is_mvp', true)->filter(function ($ik) {
                        return (int) ($ik->mvp_batch ?? 0) === 0;
                    })->count(),
                ];
            });

        return response()->json($pesertas);
    }

    public function unlockMvpPeserta(Request $request)
    {
        $request->validate([
            'peserta_id' => 'required|exists:pesertas,id',
        ]);

        $peserta = \App\Models\Peserta::find($request->peserta_id);

        if (!$peserta->is_mvp_submitted) {
            return response()->json([
                'success' => false,
                'message' => 'Peserta ini belum mengirim data MVP, tidak perlu dibuka kunci.',
            ], 422);
        }

        // Buka kunci = set is_mvp_submitted menjadi false
        // Ikan yang sudah ditandai is_mvp tetap aman, user bisa tambah/hapus lalu kirim ulang
        // ★ MVP GELOMBANG: semua pilihan MVP kembali jadi "pilihan baru" (mvp_batch = 0)
        //   dan hitungan gelombang di-reset agar sesi pengiriman dimulai dari awal.
        \DB::table('ikans')
            ->where('peserta_id', $peserta->id)
            ->where('is_mvp', true)
            ->update(['mvp_batch' => 0]);
        $peserta->is_mvp_submitted = false;
        $peserta->mvp_submit_count = 0;
        $peserta->save();

        return response()->json([
            'success' => true,
            'message' => 'Peserta "' . $peserta->nama_peserta . '" dapat kembali mendaftarkan ikan MVP.',
        ]);
    }

    /* ★ MVP GELOMBANG — admin memberi akses pengiriman MVP tambahan per peserta.
       mode=plus  : tambah 1 gelombang akses (di luar gelombang pertama).
       mode=reset : kembalikan kuota tambahan menjadi 0. */
    public function grantMvpExtraRound(Request $request)
    {
        $request->validate([
            'peserta_id' => 'required|exists:pesertas,id',
            'mode'       => 'required|in:plus,reset',
        ]);

        $peserta = \App\Models\Peserta::find($request->peserta_id);

        if ($request->mode === 'reset') {
            $peserta->mvp_extra_quota = 0;
            $peserta->save();

            return response()->json([
                'success' => true,
                'mode' => 'reset',
                'mvp_submit_count' => (int) ($peserta->mvp_submit_count ?? 0),
                'mvp_extra_quota' => 0,
                'mvp_max_rounds' => 1,
                'message' => 'Kuota gelombang MVP tambahan untuk ' . $peserta->nama_peserta . ' direset menjadi 0.',
            ]);
        }

        $peserta->mvp_extra_quota = (int) ($peserta->mvp_extra_quota ?? 0) + 1;
        $peserta->save();
        $extra = (int) $peserta->mvp_extra_quota;

        return response()->json([
            'success' => true,
            'mode' => 'plus',
            'mvp_submit_count' => (int) ($peserta->mvp_submit_count ?? 0),
            'mvp_extra_quota' => $extra,
            'mvp_max_rounds' => 1 + $extra,
            'message' => 'Akses gelombang MVP untuk ' . $peserta->nama_peserta . ' ditambah. Total akses pengiriman: ' . (1 + $extra) . ' gelombang (maksimal ' . $this->getRegistrationLimit('mvp_registration_max', 15) . ' ikan per gelombang).',
        ]);
    }

    public function exportExcel(Request $request)
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '1024M');

        $sheets = $request->query('sheets', 'all');

        $valid = [
            'all',
            'daftar',
            'team_champion',
            'mvp',
            'ranking_kk',
            'ranking_k',
            'ranking_global',
            'ranking_subtotal_kk',
            'ranking_subtotal_k',
            'ranking_subtotal_global',
            'users',
            'nominasi',
            'nilai_murni',
            'juri_assignment',
        ];

        if (!in_array($sheets, $valid)) {
            $sheets = 'all';
        }

        $label = match ($sheets) {
            'daftar'                   => 'Daftar_Ikan',
            'team_champion'            => 'Team_Champion',
            'mvp'                      => 'Data_MVP',
            'ranking_kk'               => 'Ranking_Per_Kat_Kelas',
            'ranking_k'                => 'Ranking_Per_Kategori',
            'ranking_global'           => 'Rank_Global',
            'ranking_subtotal_kk'      => 'Subtotal_Per_Kat_Kelas',
            'ranking_subtotal_k'       => 'Subtotal_Per_Kategori',
            'ranking_subtotal_global'  => 'Subtotal_Global',
            'users'                    => 'Detail_Pengguna',
            'nominasi'                 => 'Nominasi',
            'nilai_murni'              => 'Nilai_Murni_Juri',
            'juri_assignment'          => 'Penugasan_Juri',
            default                    => 'Semua_Data',
        };

        $fileName = 'LCI_Admin_' . $label . '_' . now()->format('Y-m-d_His') . '.xlsx';

        return Excel::download(new AdminExport($sheets), $fileName);
    }

    public function exportAsyncStart(Request $request)
    {
        $sheets = $request->query('sheets', 'all');
        $token  = (string) Str::uuid();
        Cache::put("export:{$token}", ['status' => 'queued'], now()->addHours(2));
        GenerateAdminExport::dispatchAfterResponse($token, $sheets);
        return response()->json(['token' => $token]);
    }

    public function exportAsyncStatus(string $token)
    {
        $data = Cache::get("export:{$token}");
        if (!$data) return response()->json(['status' => 'unknown'], 404);
        return response()->json($data);
    }

    public function exportAsyncDownload(string $token)
    {
        $data = Cache::get("export:{$token}");
        if (!$data || ($data['status'] ?? null) !== 'ready') {
            abort(404, 'File belum siap.');
        }
        return Storage::disk('local')->download($data['path'], $data['name']);
    }

        /* ═══════════════════════════════════════════
       IMPORT EXCEL — PESERTA & IKAN MASSAL
       ═══════════════════════════════════════════ */
    public function importExcel(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $autoCreateUser = $request->boolean('auto_create_user', false);
        $defaultPassword = $request->input('default_password', 'LCI_2024!');

        if ($autoCreateUser) {
            $pw = $defaultPassword;
            if (strlen($pw) < 8
                || !preg_match('/[a-z]/', $pw)
                || !preg_match('/[A-Z]/', $pw)
                || !preg_match('/[0-9]/', $pw)
                || !preg_match('/[^A-Za-z0-9]/', $pw)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Password default tidak memenuhi syarat: min 8 karakter, huruf besar, huruf kecil, angka, dan simbol.'
                ], 422);
            }
        }

        try {
            $import = new GenericImport();
            \Excel::import($import, $request->file('file'));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca file Excel: ' . $e->getMessage()
            ], 422);
        }

        $rows = $import->data;

        if (!$rows || $rows->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'File Excel kosong atau tidak memiliki data.'
            ], 422);
        }

        // ★ NORMALISASI HEADER: mapping berbagai format header ke key yang diharapkan
        $headerAliases = [
            'email'              => ['email', 'e_mail', 'e-mail'],
            'nama_peserta'       => ['nama_peserta', 'namapeserta', 'nama peserta', 'nama', 'name'],
            'jenis_keanggotaan'  => ['jenis_keanggotaan', 'jeniskeanggotaan', 'jeniskeangotaan', 'jenis keanggotaan', 'jenis', 'keanggotaan', 'tipe'],
            'detail_anggota'     => ['detail_anggota', 'detailanggota', 'detail anggota', 'asal', 'kota', 'team', 'club'],
            'kategori'           => ['kategori', 'category', 'kat'],
            'kelas'              => ['kelas', 'class', 'kls'],
            'nomor_tank'         => ['nomor_tank', 'nomortank', 'no_tank', 'notank', 'nomor tank', 'no tank', 'tank'],
        ];

        $rows = $rows->map(function ($row) use ($headerAliases) {
            $normalized = [];
            foreach ($row as $key => $value) {
                $found = false;
                foreach ($headerAliases as $target => $aliases) {
                    $cleanKey = strtolower(preg_replace('/[^a-z0-9]/', '', (string) $key));
                    foreach ($aliases as $alias) {
                        $cleanAlias = strtolower(preg_replace('/[^a-z0-9]/', '', $alias));
                        if ($cleanKey === $cleanAlias) {
                            $normalized[$target] = $value;
                            $found = true;
                            break 2;
                        }
                    }
                }
                if (!$found) {
                    $normalized[$key] = $value;
                }
            }
            return collect($normalized);
        });

        // Validasi header wajib
        $firstRow = $rows->first();
        $requiredHeaders = ['email', 'nama_peserta', 'jenis_keanggotaan', 'detail_anggota', 'kategori'];
        $missing = [];
        foreach ($requiredHeaders as $h) {
            if (!collect($firstRow)->has($h)) {
                $missing[] = $h;
            }
        }
        if (!empty($missing)) {
            return response()->json([
                'success' => false,
                'message' => 'Header wajib tidak ditemukan: <b>' . implode(', ', $missing) . '</b>. Dibutuhkan: Email, Nama Peserta, Jenis Keanggotaan, Detail Anggota, Kategori, Kelas'
            ], 422);
        }

        // Batas aman
        if ($rows->count() > 5000) {
            return response()->json([
                'success' => false,
                'message' => 'File terlalu besar. Maksimal 5.000 baris per import. File Anda: ' . $rows->count() . ' baris.'
            ], 422);
        }

        $noKelasKategori = \App\Helpers\Taxonomy::noKelasNames();
        $validKategori = \App\Helpers\Taxonomy::categoryNames();
        $validKelas = ['A', 'B', 'C', 'D', 'E'];

        $imported = 0;
        $skipped = 0;
        $createdUsers = 0;
        $errors = [];

        // Pre-load users untuk performa
        $allEmails = $rows->map(function ($r) { return strtolower(trim((string) $r->get('email', ''))); })
            ->filter()
            ->unique()
            ->values()
            ->toArray();
        $userMap = User::whereIn(\DB::raw('LOWER(email)'), $allEmails)
            ->get()
            ->keyBy(function ($u) { return strtolower($u->email); });

        // ★ Nomor tank terpakai (validasi kolom opsional Nomor Tank)
        $usedTanksAdmin = Ikan::whereNotNull('nomor_tank')->pluck('nomor_tank')->map(fn($n) => (int) $n)->flip()->toArray();

        \DB::beginTransaction();
        try {
            foreach ($rows as $rowIndex => $row) {
                $rowNum = $rowIndex + 2;

                $email = strtolower(trim((string) $row->get('email', '')));
                $namaPeserta = trim((string) $row->get('nama_peserta', ''));
                $jenisKeanggotaan = strtolower(trim((string) $row->get('jenis_keanggotaan', 'perorangan')));
                $detailAnggota = trim((string) $row->get('detail_anggota', '-'));
                $kategori = trim((string) $row->get('kategori', ''));
                $kelas = trim((string) $row->get('kelas', ''));

                // Skip baris kosong total
                if (!$email && !$namaPeserta && !$kategori) continue;

                // ── Validasi ──
                if (!$email) { $errors[] = "Baris {$rowNum}: Email kosong."; $skipped++; continue; }
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = "Baris {$rowNum}: Email tidak valid ({$email})."; $skipped++; continue; }
                if (!$namaPeserta) { $errors[] = "Baris {$rowNum}: Nama peserta kosong."; $skipped++; continue; }
                if (!$kategori) { $errors[] = "Baris {$rowNum}: Kategori kosong."; $skipped++; continue; }
                $katMatch = null;
                foreach ($validKategori as $vk) { if (strcasecmp($vk, $kategori) === 0) { $katMatch = $vk; break; } }
                if ($katMatch === null) { $errors[] = "Baris {$rowNum}: Kategori '{$kategori}' tidak dikenal."; $skipped++; continue; }
                $kategori = $katMatch;

                $jenisKeanggotaan = 'team'; // ★ Peserta hasil import selalu TEAM
                if (!$detailAnggota) $detailAnggota = '-';

                if (in_array($kategori, $noKelasKategori)) {
                    $kelas = null;
                } else {
                    if (!$kelas || !in_array(strtoupper($kelas), $validKelas)) {
                        $errors[] = "Baris {$rowNum}: Kelas wajib (A-E) untuk kategori {$kategori}."; $skipped++; continue;
                    }
                    $kelas = strtoupper($kelas);
                }

                // ── Nomor Tank (opsional) ──
                $nomorTankVal = null;
                $tankRawAdmin = trim((string) $row->get('nomor_tank', ''));
                if ($tankRawAdmin !== '') {
                    if (!ctype_digit($tankRawAdmin)) { $errors[] = "Baris {$rowNum}: Nomor tank tidak valid."; $skipped++; continue; }
                    $nAdmin = (int) $tankRawAdmin;
                    if (isset($usedTanksAdmin[$nAdmin])) { $errors[] = "Baris {$rowNum} (Kategori {$kategori}): Nomor tank {$nAdmin} sudah dipakai."; $skipped++; continue; }
                    try {
                        [$rngAdmin, $lblAdmin] = $this->getManualTankAllowedRanges($kategori, $kelas);
                    } catch (\Throwable $e) { $errors[] = "Baris {$rowNum}: " . $e->getMessage(); $skipped++; continue; }
                    if (!$this->tankNumberInsideRanges($nAdmin, $rngAdmin)) {
                        $errors[] = "Baris {$rowNum} (Kategori {$kategori}): Nomor {$nAdmin} di luar rentang {$lblAdmin} (" . $this->formatTankRanges($rngAdmin) . ")."; $skipped++; continue;
                    }
                    $usedTanksAdmin[$nAdmin] = true;
                    $nomorTankVal = $nAdmin;
                }

                // ── Cari user ──
                $user = $userMap->get($email);

                if (!$user) {
                    if ($autoCreateUser) {
                        $user = User::create([
                            'name'           => $namaPeserta,
                            'email'          => $email,
                            'password'       => bcrypt($defaultPassword),
                            'plain_password' => $defaultPassword,
                            'role'           => 'user',
                        ]);
                        $userMap[$email] = $user;
                        $createdUsers++;
                    } else {
                        $errors[] = "Baris {$rowNum}: Email '{$email}' belum terdaftar sebagai user.";
                        $skipped++;
                        continue;
                    }
                }

                // ── Create / update Peserta ──
                $peserta = Peserta::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'nama_peserta'      => $namaPeserta,
                        'jenis_keanggotaan' => $jenisKeanggotaan,
                        'detail_anggota'    => $detailAnggota,
                    ]
                );

                if (!$peserta->wasRecentlyCreated) {
                    $peserta->nama_peserta      = $namaPeserta;
                    $peserta->jenis_keanggotaan = $jenisKeanggotaan;
                    $peserta->detail_anggota    = $detailAnggota;
                    $peserta->save();
                }

                // ── Create Ikan ──
                Ikan::create([
                    'peserta_id'        => $peserta->id,
                    'nama_peserta'      => $peserta->nama_peserta,
                    'detail_anggota'    => $peserta->detail_anggota,
                    'jenis_keanggotaan' => $peserta->jenis_keanggotaan,
                    'kategori'          => $kategori,
                    'kelas'             => $kelas,
                    'nomor_tank'        => $nomorTankVal,
                    'dibuat_oleh'       => 'admin_import',
                ]);

                $imported++;
            }

            \DB::commit();
        } catch (\Exception $e) {
            \DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses import (baris ~' . ($rowNum ?? '?') . '): ' . $e->getMessage()
            ], 500);
        }

        // Defer Google Sheets sync
        if ($imported > 0) {
            $sheetsSync = $this->sheetsSync;
            app()->terminating(function () use ($sheetsSync) {
                try {
                    if ($sheetsSync->isReady()) {
                        $sheetsSync->syncSemuaPeserta();
                    }
                } catch (\Exception $e) {
                    \Log::warning('Sheets sync gagal saat import Excel: ' . $e->getMessage());
                }
            });
        }

        $summary = "Berhasil import <b>{$imported}</b> data ikan.";
        if ($createdUsers > 0) $summary .= " <b>{$createdUsers}</b> user baru dibuat.";
        if ($skipped > 0) $summary .= " <b>{$skipped}</b> baris dilewati.";

        return response()->json([
            'success'       => true,
            'message'       => $summary,
            'imported'      => $imported,
            'skipped'       => $skipped,
            'created_users' => $createdUsers,
            'errors'        => $errors,
        ]);
    }

    public function downloadImportTemplate()
    {
        $data = [
            ['Email', 'Nama Peserta', 'Jenis Keanggotaan', 'Detail Anggota', 'Kategori', 'Kelas', 'Nomor Tank'],
            ['contoh@email.com', 'John Doe', 'perorangan', 'Jakarta', 'Cencu', 'A', ''],
            ['team@email.com', 'Louhan Club', 'team', 'Louhan Fanatic Jakarta', 'Chingwa', 'B', ''],
            ['bonsai@email.com', 'Bonsai Lover', 'perorangan', 'Surabaya', 'Bonsai', '', ''],
        ];

        return Excel::download(new ArrayExport($data), 'Template_Import_Peserta_Ikan.xlsx');
    }
    
    public function getPointRanking(Request $request)
    {
        $scope = $request->query('scope', 'per_kategori_kelas');
        $filterKategori = $request->query('kategori', '');
        $filterKelas = $request->query('kelas', '');

        if ($scope === 'global') {
            $limit = 10;

            $ikans = Ikan::whereNotNull('nomor_tank')
                ->whereHas('scorings', function ($q) {})
                ->with(['peserta', 'scorings' => function ($q) {}, 'scorings.juri', 'scorings.grandJuri', 'bonusPoints'])
                ->get();

            $allItems = [];
            foreach ($ikans as $ikan) {
                $scorings = $ikan->scorings;
                if ($scorings->isEmpty()) continue;

                $totalNilaiSemua = 0;
                $jumlahJuriYangNilai = 0;
                $avgDetail = [];

                foreach ($scorings as $s) {
                    if ($s->total_nilai) {
                        $totalNilaiSemua += $s->total_nilai;
                        $jumlahJuriYangNilai++;
                    }
                    if ($s->nilai_detail && is_array($s->nilai_detail)) {
                        foreach ($s->nilai_detail as $kat => $fields) {
                            foreach ($fields as $fid => $val) {
                                if (!isset($avgDetail[$kat][$fid])) {
                                    $avgDetail[$kat][$fid] = ['sum' => 0, 'count' => 0];
                                }
                                $avgDetail[$kat][$fid]['sum'] += (float)($val ?? 0);
                                $avgDetail[$kat][$fid]['count']++;
                            }
                        }
                    }
                }

                $finalAvgDetail = [];
                if ($jumlahJuriYangNilai > 0) {
                    foreach ($avgDetail as $kat => $fields) {
                        $finalAvgDetail[$kat] = [];
                        foreach ($fields as $fid => $d) {
                            $finalAvgDetail[$kat][$fid] = $d['count'] > 0
                                ? $d['sum'] / $d['count']
                                : 0;
                        }
                    }
                }

                $defectSource = $scorings->first(function ($s) { return $s->edited_by_grand_juri; })
                            ?? $scorings->sortByDesc('updated_at')->first();
                $mergedDefect = [
                    'raw_head_penalty'    => $defectSource ? ($defectSource->raw_head_penalty    ?: ['0']) : ['0'],
                    'raw_face_penalty'    => $defectSource ? ($defectSource->raw_face_penalty    ?: ['0']) : ['0'],
                    'raw_body_penalty'    => $defectSource ? ($defectSource->raw_body_penalty    ?: ['0']) : ['0'],
                    'raw_finnage_penalty' => $defectSource ? ($defectSource->raw_finnage_penalty ?: ['0']) : ['0'],
                ];
                $totalPoint = PointCalculator::hitungPoint($ikan->kategori, $finalAvgDetail, $mergedDefect);
                $totalBonus = (int) $ikan->bonusPoints->sum('points');
                $finalPoint = $totalPoint + $totalBonus;

                $allItems[] = [
                    'ikan_id'           => $ikan->id,
                    'nama_peserta'      => $ikan->nama_peserta ?? 'Unknown',
                    'detail_anggota'    => $ikan->detail_anggota ?? '—',
                    'kategori'          => $ikan->kategori,
                    'kelas'             => $ikan->kelas ?? '-',
                    'nomor_tank'        => $ikan->nomor_tank,
                    'total_nilai_semua' => $totalNilaiSemua,
                    'total_point'       => (float) $totalPoint,
                    'total_bonus'       => $totalBonus,
                    'final_point'       => (float) $finalPoint,
                    'jumlah_juri'       => $jumlahJuriYangNilai,
                    'is_locked'         => (bool) $ikan->is_locked,
                ];
            }

            // ★ Build lookup map untuk is_locked
            $globalLockMap = [];
            foreach ($allItems as $ai) {
                $globalLockMap[$ai['ikan_id']] = $ai['is_locked'] ?? false;
            }

            $ranked = PointCalculator::hitungRankPoints($allItems, 'total_point');
            // ★ Re-attach is_locked setelah ranking
            foreach ($ranked as &$r) {
                if (isset($r['ikan_id']) && isset($globalLockMap[$r['ikan_id']])) {
                    $r['is_locked'] = $globalLockMap[$r['ikan_id']];
                } else {
                    $r['is_locked'] = false;
                }
            }
            unset($r);
            $totalRanked = count($ranked);
            $topItems = array_slice($ranked, 0, $limit);

            return response()->json([[
                'group_name' => 'Rank Global — Top ' . $limit . ' dari ' . $totalRanked,
                'total'      => $totalRanked,
                'data'       => $topItems,
            ]]);
        }

        $query = Ikan::whereNotNull('nomor_tank')
            ->whereHas('scorings', function ($q) {})
            ->with(['peserta', 'scorings' => function ($q) {}, 'scorings.grandJuri', 'bonusPoints']);

        if ($filterKategori) $query->where('kategori', $filterKategori);
        if ($filterKelas) $query->where('kelas', $filterKelas);

        $ikans = $query->orderBy('nomor_tank')->get();
        $groups = [];

        foreach ($ikans as $ikan) {
            $scorings = $ikan->scorings;
            if ($scorings->isEmpty()) continue;

            $totalNilaiSemua = 0;
            $jumlahJuriYangNilai = 0;
            $avgDetail = [];

            foreach ($scorings as $s) {
                if ($s->total_nilai) {
                    $totalNilaiSemua += $s->total_nilai;
                    $jumlahJuriYangNilai++;
                }
                if ($s->nilai_detail && is_array($s->nilai_detail)) {
                    foreach ($s->nilai_detail as $kat => $fields) {
                        foreach ($fields as $fid => $val) {
                            if (!isset($avgDetail[$kat][$fid])) {
                                $avgDetail[$kat][$fid] = ['sum' => 0, 'count' => 0];
                            }
                            $avgDetail[$kat][$fid]['sum'] += (float)($val ?? 0);
                            $avgDetail[$kat][$fid]['count']++;
                        }
                    }
                }
            }

            $finalAvgDetail = [];
            if ($jumlahJuriYangNilai > 0) {
                foreach ($avgDetail as $kat => $fields) {
                    $finalAvgDetail[$kat] = [];
                    foreach ($fields as $fid => $d) {
                        $finalAvgDetail[$kat][$fid] = $d['count'] > 0
                            ? $d['sum'] / $d['count']
                            : 0;
                    }
                }
            }

            $defectSource = $scorings->first(function ($s) { return $s->edited_by_grand_juri; })
                        ?? $scorings->sortByDesc('updated_at')->first();
            $mergedDefect = [
                'raw_head_penalty'    => $defectSource ? ($defectSource->raw_head_penalty    ?: ['0']) : ['0'],
                'raw_face_penalty'    => $defectSource ? ($defectSource->raw_face_penalty    ?: ['0']) : ['0'],
                'raw_body_penalty'    => $defectSource ? ($defectSource->raw_body_penalty    ?: ['0']) : ['0'],
                'raw_finnage_penalty' => $defectSource ? ($defectSource->raw_finnage_penalty ?: ['0']) : ['0'],
            ];

            $totalPoint = PointCalculator::hitungPoint($ikan->kategori, $finalAvgDetail, $mergedDefect);
            $totalBonus = (int) $ikan->bonusPoints->sum('points');
            $finalPoint = $totalPoint + $totalBonus;
            $noKelasKategori = \App\Helpers\Taxonomy::noKelasNames();

            if ($scope === 'per_kategori' || in_array($ikan->kategori, $noKelasKategori) || !$ikan->kelas) {
                $key = $ikan->kategori;
            } else {
                $key = $ikan->kategori . ' - Kelas ' . $ikan->kelas;
            }

            $groups[$key][] = [
                'ikan_id'           => $ikan->id,
                'nama_peserta'      => $ikan->nama_peserta ?? 'Unknown',
                'detail_anggota'    => $ikan->detail_anggota ?? '—',
                'kategori'          => $ikan->kategori,
                'kelas'             => $ikan->kelas ?? '-',
                'nomor_tank'        => $ikan->nomor_tank,
                'total_nilai_semua' => $totalNilaiSemua,
                'total_point'       => (float) $totalPoint,
                'total_bonus'       => $totalBonus,
                'final_point'       => (float) $finalPoint,
                'jumlah_juri'       => $jumlahJuriYangNilai,
                'is_locked'         => (bool) $ikan->is_locked,
            ];
        }

        // ★ Build lookup map untuk is_locked (hitungRankPoints mungkin strip field tambahan)
        $ikanLockMap = [];
        foreach ($groups as $name => $items) {
            foreach ($items as $item) {
                $ikanLockMap[$item['ikan_id']] = $item['is_locked'] ?? false;
            }
        }

        $result = [];
        foreach ($groups as $name => $items) {
            $ranked   = PointCalculator::hitungRankPoints($items, 'total_point');
            // ★ Re-attach is_locked setelah ranking
            foreach ($ranked as &$r) {
                if (isset($r['ikan_id']) && isset($ikanLockMap[$r['ikan_id']])) {
                    $r['is_locked'] = $ikanLockMap[$r['ikan_id']];
                } else {
                    $r['is_locked'] = false;
                }
            }
            unset($r);
            $totalAll = count($ranked);
            $top10    = array_slice($ranked, 0, 10);
            $result[] = [
                'group_name' => $name . ' — Top 10 dari ' . $totalAll,
                'total'      => $totalAll,
                'data'       => $top10,
            ];
        }
        usort($result, function ($a, $b) { return strcmp($a['group_name'], $b['group_name']); });

        return response()->json($result);
    }

        /* ═══════════════════════════════════════════
       KALKULATOR POINT JUMBO
       Mengambil daftar Jumbo bernilai, lalu menghitung point-nya 
       menggunakan rumus kategori lain (misal: Cencu)
       ═══════════════════════════════════════════ */
    public function getJumboScoredIkans()
    {
        $ikans = Ikan::where('kategori', 'Jumbo')
            ->whereNotNull('nomor_tank')
            ->whereHas('scorings')
            ->withCount('scorings')
            ->orderBy('nomor_tank')
            ->get()
            ->map(function ($ikan) {
                return [
                    'id'            => $ikan->id,
                    'nomor_tank'    => $ikan->nomor_tank ?? '?',
                    'nama_peserta'  => $ikan->nama_peserta ?? '-',
                    'jumlah_juri'   => $ikan->scorings_count,
                ];
            });

        return response()->json($ikans);
    }

    public function calcJumboPoint(Request $request)
    {
        $request->validate([
            'ikan_id'        => 'required|exists:ikans,id',
            'target_kategori' => 'required|string',
        ]);

        $ikan = Ikan::where('id', $request->ikan_id)
            ->where('kategori', 'Jumbo')
            ->with('scorings', 'scorings.juri', 'scorings.grandJuri')
            ->first();

        if (!$ikan) {
            return response()->json(['success' => false, 'message' => 'Ikan Jumbo tidak ditemukan.'], 404);
        }

        if ($ikan->scorings->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Ikan ini belum memiliki nilai dari juri.'], 422);
        }

        // ═══ HITUNG RATA-RATA NILAI DETAIL & DEFECT (SAMA PERSIS LOGIKA GRAND JURI) ═══
        $totalNilaiSemua = 0;
        $jumlahJuriYangNilai = 0;
        $avgDetail = [];

        foreach ($ikan->scorings as $s) {
            if ($s->total_nilai) {
                $totalNilaiSemua += $s->total_nilai;
                $jumlahJuriYangNilai++;
            }
            if ($s->nilai_detail && is_array($s->nilai_detail)) {
                foreach ($s->nilai_detail as $kat => $fields) {
                    foreach ($fields as $fid => $val) {
                        if (!isset($avgDetail[$kat][$fid])) {
                            $avgDetail[$kat][$fid] = ['sum' => 0, 'count' => 0];
                        }
                        $avgDetail[$kat][$fid]['sum'] += (float)($val ?? 0);
                        $avgDetail[$kat][$fid]['count']++;
                    }
                }
            }
        }

        $finalAvgDetail = [];
        if ($jumlahJuriYangNilai > 0) {
            foreach ($avgDetail as $kat => $fields) {
                $finalAvgDetail[$kat] = [];
                foreach ($fields as $fid => $d) {
                    $finalAvgDetail[$kat][$fid] = $d['count'] > 0 ? $d['sum'] / $d['count'] : 0;
                }
            }
        }

        // Ambil defect data: prioritas Grand Juri edit, fallback ke scoring terbaru
        $mergedDefect = [
            'raw_head_penalty'    => ['0'],
            'raw_face_penalty'    => ['0'],
            'raw_body_penalty'    => ['0'],
            'raw_finnage_penalty' => ['0'],
        ];
        $grandEdited = $ikan->scorings->first(function ($s) { return $s->edited_by_grand_juri; });
        $defectSource = $grandEdited ?: $ikan->scorings->sortByDesc('updated_at')->first();
        if ($defectSource) {
            $mergedDefect['raw_head_penalty']    = $defectSource->raw_head_penalty    ?: ['0'];
            $mergedDefect['raw_face_penalty']    = $defectSource->raw_face_penalty    ?: ['0'];
            $mergedDefect['raw_body_penalty']    = $defectSource->raw_body_penalty    ?: ['0'];
            $mergedDefect['raw_finnage_penalty'] = $defectSource->raw_finnage_penalty ?: ['0'];
        }

        // ═══ KALKULASI MENGGUNAKAN TARGET KATEGORI ═══
        $targetKat = $request->target_kategori;
        
        // Cek apakah config rumus kategori target tersedia
        $cfgExists = ScoringPointConfig::where('kategori', $targetKat)->exists();
        if (!$cfgExists) {
            return response()->json([
                'success' => false, 
                'message' => 'Rumus point untuk kategori "' . $targetKat . '" belum dikonfigurasi di database.'
            ], 422);
        }

        $totalPoint = PointCalculator::hitungPoint($targetKat, $finalAvgDetail, $mergedDefect);
        $breakdown  = PointCalculator::hitungBreakdown($targetKat, $finalAvgDetail, $mergedDefect);

        return response()->json([
            'success' => true,
            'data'    => [
                'nomor_tank'     => $ikan->nomor_tank ?? '?',
                'nama_peserta'   => $ikan->nama_peserta ?? '-',
                'total_point'    => round($totalPoint, 2),
                'point_breakdown'=> $breakdown,
            ]
        ]);
    }

    /* ═══════════════════════════════════════════
       PENGATURAN KUNCI PENILAIAN JURI
       Admin bisa mengunci/membuka akses penjurian.
       Meskipun nominasi sudah approved, juri TIDAK
       bisa mengisi penilaian selama sesi terkunci.
       ═══════════════════════════════════════════ */
    public function toggleScoringLock()
    {
        $current = \DB::table('settings')->where('key', 'scoring_unlocked')->value('value');
        $newVal  = ($current === '1') ? '0' : '1';

        \DB::table('settings')->updateOrInsert(
            ['key' => 'scoring_unlocked'],
            ['value' => $newVal, 'updated_at' => now()]
        );

        return response()->json([
            'success'          => true,
            'scoring_unlocked' => (bool) $newVal,
            'message'          => $newVal === '1'
                ? 'Sesi Penjurian DIBUKA — Juri sudah dapat mengisi penilaian.'
                : 'Sesi Penjurian DIKUNCI — Juri tidak dapat mengisi penilaian.',
        ]);
    }

    public function getScoringStatus()
    {
        $unlocked = (bool) (\DB::table('settings')->where('key', 'scoring_unlocked')->value('value') ?? false);
        return response()->json(['scoring_unlocked' => $unlocked]);
    }

    /* ═══════════════════════════════════════════
       KIRIM HASIL NOMINASI KE SEMUA PESERTA
       Toggle global (mirip BUKA PENILAIAN JURI).
       ═══════════════════════════════════════════ */
    public function toggleNominasiPublish()
    {
        $current = \DB::table('settings')->where('key', 'nominasi_published')->value('value');
        $newVal  = ($current === '1') ? '0' : '1';

        \DB::table('settings')->updateOrInsert(
            ['key' => 'nominasi_published'],
            ['value' => $newVal, 'updated_at' => now()]
        );

        return response()->json([
            'success'            => true,
            'nominasi_published' => (bool) $newVal,
            'message'            => $newVal === '1'
                ? 'Hasil Nominasi DIKIRIM — Semua peserta sekarang dapat melihat hasil nominasi.'
                : 'Hasil Nominasi DICABUT — Peserta tidak dapat melihat hasil nominasi.',
        ]);
    }

    public function getNominasiPublishStatus()
    {
        $published = (bool) (\DB::table('settings')->where('key', 'nominasi_published')->value('value') ?? false);
        return response()->json(['nominasi_published' => $published]);
    }

    public function updateNominasiDefect(Request $request)
    {
        $request->validate([
            'nominasi_id' => 'required|integer|exists:nominasis,id',
            'defects'     => 'nullable|array',
        ]);

        $nominasi = Nominasi::with(['ikan', 'juri'])->find($request->json('nominasi_id'));

        if (!$nominasi) {
            return response()->json([
                'success' => false,
                'message' => 'Nominasi tidak ditemukan.',
            ], 404);
        }

        $payload = $this->normalizeNominasiDefectPayload($request->json('defects') ?? []);

        $nominasi->update($payload);

        $nomorTank = $nominasi->ikan->nomor_tank ?? '-';

        $sync = $this->sheetsSync;

        try {
            app()->terminating(function () use ($sync) {
                if (!$sync->isReady()) return;

                try { $sync->syncSemuaNominasi(); } catch (\Exception $e) { \Log::warning('Async-sync SemuaNominasi update defect nominasi: ' . $e->getMessage()); }
                try { $sync->syncSemuaPilNom(); } catch (\Exception $e) { \Log::warning('Async-sync SemuaPilNom update defect nominasi: ' . $e->getMessage()); }
                try { $sync->syncHasilNominasi(); } catch (\Exception $e) { \Log::warning('Async-sync HasilNominasi update defect nominasi: ' . $e->getMessage()); }
                try { $sync->syncNominasiFix(); } catch (\Exception $e) { \Log::warning('Async-sync NominasiFix update defect nominasi: ' . $e->getMessage()); }
            });
        } catch (\Exception $e) {
            \Log::warning('Register sync update defect nominasi gagal: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Defect nominasi Tank #' . $nomorTank . ' berhasil diperbarui.',
            'defects' => $payload,
        ]);
    }

    public function resetRejectedNominasi(Request $request)
    {
        $request->validate([
            'nominasi_id' => 'required|exists:nominasis,id',
        ]);

        $nominasi = \App\Models\Nominasi::find($request->nominasi_id);

        // Hanya bisa reset yang berstatus rejected
        if ($nominasi->status !== 'rejected') {
            return response()->json([
                'success' => false, 
                'message' => 'Hanya nominasi berstatus DITOLAK yang bisa di-reset.'
            ], 422);
        }

        // Hapus record nominasi sehingga juri bisa mengajukan ulang
        $nominasi->delete();

        // Auto-sync ke Sheets
        try { 
            app(\App\Services\SheetsSyncService::class)->syncSemuaNominasi(); 
        } catch (\Exception $e) { 
            \Log::error('Sync nominasi gagal (reset-rejected): ' . $e->getMessage()); 
        }

        return response()->json([
            'success' => true, 
            'message' => 'Nominasi berhasil di-reset. Juri kini dapat mengajukan ulang tank ini.'
        ]);
    }

    public function hapusNominasi(Request $request)
    {
        $request->validate([
            'nominasi_id' => 'required|integer|exists:nominasis,id',
        ]);

        $nominasi = Nominasi::with(['ikan', 'juri'])->find($request->nominasi_id);

        if (!$nominasi) {
            return response()->json([
                'success' => false,
                'message' => 'Nominasi tidak ditemukan.',
            ], 404);
        }

        $nomorTank = $nominasi->ikan->nomor_tank ?? '?';
        $juriName  = $nominasi->juri->name ?? 'Juri';
        $status    = strtoupper($nominasi->status ?? '-');

        /*
        * Penting:
        * - Yang dihapus hanya record nominasis.
        * - Data ikan/tank/peserta tidak dihapus.
        * - Karena halaman penjurian juri membaca Nominasi status approved,
        *   menghapus nominasi approved akan mengeluarkan tank ini dari daftar penjurian juri terkait.
        */
        \DB::transaction(function () use ($nominasi) {
            $nominasi->delete();
        });

        $sync = $this->sheetsSync;

        try {
            app()->terminating(function () use ($sync) {
                if (!$sync->isReady()) return;

                try { $sync->syncSemuaNominasi(); } catch (\Throwable $e) { \Log::error('Async-sync SemuaNominasi hapus nominasi: ' . $e->getMessage()); }
                try { $sync->syncSemuaPilNom(); } catch (\Throwable $e) { \Log::error('Async-sync SemuaPilNom hapus nominasi: ' . $e->getMessage()); }
                try { $sync->syncHasilNominasi(); } catch (\Throwable $e) { \Log::error('Async-sync HasilNominasi hapus nominasi: ' . $e->getMessage()); }
                try { $sync->syncNominasiFix(); } catch (\Throwable $e) { \Log::error('Async-sync NominasiFix hapus nominasi: ' . $e->getMessage()); }
            });
        } catch (\Throwable $e) {
            \Log::error('Gagal register async hapus nominasi: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Nominasi Tank ' . $nomorTank . ' milik ' . $juriName . ' berhasil dihapus dari nominasi. Status sebelumnya: ' . $status . '.',
        ]);
    }

    public function getResultsStatus()
    {
        $pesertas = Peserta::with('user')
            ->whereHas('user')
            ->orderBy('nama_peserta')
            ->get();

        $users = $pesertas->map(function ($p) {
            $u = $p->user;
            if (!$u) return null;

            $finalCount = $p->ikans()
                ->where('is_locked', true)
                ->whereNotNull('nomor_tank')
                ->whereHas('scorings')
                ->count();

            return [
                'id'                 => $u->id,
                'name'               => $u->name,
                'email'              => $u->email,
                'has_peserta'        => true,
                'result_unlocked'    => $p->result_unlocked_at !== null,
                'result_unlocked_at' => $p->result_unlocked_at
                    ? $p->result_unlocked_at->format('d M Y H:i')
                    : null,
                'locked_ikan_count'  => $finalCount,
                'final_ikan_count'   => $finalCount,
                'jenis_keanggotaan'  => $p->jenis_keanggotaan ?? 'perorangan',
                'detail_anggota'     => $p->detail_anggota ?? '-',
                'display_name'       => ($p->jenis_keanggotaan === 'team' && $p->detail_anggota)
                    ? $p->detail_anggota
                    : ($p->nama_peserta ?: $u->name),
            ];
        })->filter()->values();

        $globalPublished = \DB::table('settings')
        ->where('key', 'results_global_published')
        ->value('value') === '1';

        return response()->json([
            'users'            => $users,
            'total_published'  => Peserta::whereNotNull('result_unlocked_at')->count(),
            'total_peserta'    => Peserta::whereHas('user')->count(),
            'global_published' => $globalPublished,
        ]);
    }

    public function bukaSemuaKunci()
    {
        $count = Ikan::where('is_locked', true)->update(['is_locked' => false]);
        return response()->json([
            'success' => true,
            'message' => $count . ' ikan berhasil dibuka kuncinya.',
        ]);
    }

    public function publishResultsAll()
    {
        $pesertas = Peserta::whereHas('ikans', function ($q) {
                $q->where('is_locked', true)
                ->whereNotNull('nomor_tank')
                ->whereHas('scorings');
            })
            ->whereNotNull('user_id')
            ->get();

        \DB::table('settings')->updateOrInsert(
            ['key' => 'results_global_published'],
            ['value' => '1', 'updated_at' => now()]
        );

        foreach ($pesertas as $p) {
            $p->update(['result_unlocked_at' => now()]);
            \Cache::forget('user_results_' . $p->user_id);
        }

        return response()->json([
            'success' => true,
            'message' => 'Hasil juara berhasil dikirim ke ' . $pesertas->count() . ' peserta yang memiliki ikan final/terkunci.',
            'published_count' => $pesertas->count(),
        ]);
    }

    public function publishResultUser(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $peserta = Peserta::where('user_id', $request->user_id)->first();

        if (!$peserta) {
            return response()->json([
                'success' => false,
                'message' => 'Peserta tidak ditemukan.',
            ], 404);
        }

        $finalCount = $peserta->ikans()
            ->where('is_locked', true)
            ->whereNotNull('nomor_tank')
            ->whereHas('scorings')
            ->count();

        if ($finalCount <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Peserta ini belum memiliki ikan final. Pastikan ikan sudah punya nomor tank, sudah dinilai, dan sudah dikunci oleh Grand Juri/Admin.',
            ], 422);
        }

        $peserta->update(['result_unlocked_at' => now()]);
        \Cache::forget('user_results_' . $request->user_id);

        return response()->json([
            'success' => true,
            'message' => 'Hasil juara berhasil dikirim ke peserta.',
            'final_ikan_count' => $finalCount,
        ]);
    }

    public function unpublishResultUser(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $peserta = Peserta::where('user_id', $request->user_id)->first();

        if (!$peserta) {
            return response()->json([
                'success' => false,
                'message' => 'Peserta tidak ditemukan.',
            ], 404);
        }

        $peserta->update(['result_unlocked_at' => null]);
        \Cache::forget('user_results_' . $request->user_id);

        return response()->json([
            'success' => true,
            'message' => 'Akses hasil juara berhasil dicabut dari peserta.',
        ]);
    }

    public function unpublishResultsAll()
    {
        \DB::table('settings')->updateOrInsert(
            ['key' => 'results_global_published'],
            ['value' => '0', 'updated_at' => now()]
        );

        $pesertas = Peserta::whereNotNull('result_unlocked_at')->get();

        foreach ($pesertas as $p) {
            \Cache::forget('user_results_' . $p->user_id);
            $p->update(['result_unlocked_at' => null]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Akses hasil juara berhasil dicabut dari semua peserta.',
            'unpublished_count' => $pesertas->count(),
        ]);
    }

    /* ═══════════════════════════════════════════
       PIAGAM HASIL JUARA (sertifikat per peserta/team)
       ═══════════════════════════════════════════ */
    public function getPiagamRecipients()
    {
        $pesertas = Peserta::with('user')
            ->whereHas('user')
            ->orderBy('nama_peserta')
            ->get();

        $piagamsByPeserta = \App\Models\Piagam::orderByDesc('created_at')
            ->get()
            ->groupBy('peserta_id');

        $rows = $pesertas->map(function ($p) use ($piagamsByPeserta) {
            $u = $p->user;
            if (!$u) return null;

            $list = ($piagamsByPeserta[$p->id] ?? collect())->map(function ($pg) {
                return [
                    'id'            => $pg->id,
                    'judul'         => $pg->judul,
                    'original_name' => $pg->original_name,
                    'kategori'      => $pg->kategori,
                    'kelas'         => $pg->kelas,
                    'url'           => route('piagam.serve', $pg->id),
                    'created_at'    => optional($pg->created_at)->format('d M Y H:i'),
                ];
            })->values();

            $displayName = ($p->jenis_keanggotaan === 'team' && $p->detail_anggota)
                ? $p->detail_anggota
                : ($p->nama_peserta ?: $u->name);

            // kategori ikan milik peserta → untuk filter "per kategori"
            $kategoris = $p->ikans()
                ->whereNotNull('kategori')
                ->distinct()
                ->pluck('kategori')
                ->filter()
                ->values()
                ->toArray();

            return [
                'peserta_id'        => $p->id,
                'name'              => $displayName,
                'email'             => $u->email,
                'jenis_keanggotaan' => $p->jenis_keanggotaan ?? 'perorangan',
                'kategoris'         => $kategoris,
                'piagam_count'      => $list->count(),
                'piagams'           => $list,
            ];
        })->filter()->values();

        return response()->json([
            'recipients'   => $rows,
            'total_piagam' => \App\Models\Piagam::count(),
        ]);
    }

    public function uploadPiagam(Request $request)
    {
        $request->validate([
            'peserta_id' => 'required|integer',
            'judul'      => 'nullable|string|max:255',
            'kategori'   => 'nullable|string|max:255',
            'kelas'      => 'nullable|string|max:20',
            'files'      => 'required',
            'files.*'    => 'file|mimes:jpg,jpeg,png,webp,pdf|max:5120', // maks 5MB/file
        ]);

        $peserta = Peserta::find($request->peserta_id);
        if (!$peserta) {
            return response()->json(['success' => false, 'message' => 'Peserta tidak ditemukan.'], 404);
        }

        $files = $request->file('files');
        if (!is_array($files)) {
            $files = $files ? [$files] : [];
        }
        if (empty($files)) {
            return response()->json(['success' => false, 'message' => 'Tidak ada file yang diunggah.'], 422);
        }

        $created = 0;
        foreach ($files as $file) {
            $ext  = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $name = 'piagam_' . $peserta->id . '_' . now()->format('YmdHis') . '_' . Str::random(6) . '.' . $ext;
            $path = $file->storeAs('piagam', $name, 'public');

            \App\Models\Piagam::create([
                'peserta_id'    => $peserta->id,
                'kategori'      => $request->kategori,
                'kelas'         => $request->kelas,
                'judul'         => $request->judul,
                'path'          => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime'          => $file->getClientMimeType(),
                'size'          => (int) $file->getSize(),
                'uploaded_by'   => auth()->id(),
            ]);

            $created++;
        }

        return response()->json([
            'success' => true,
            'message' => $created . ' piagam berhasil dikirim ke ' . ($peserta->nama_peserta ?: 'peserta') . '.',
            'count'   => $created,
        ]);
    }

    public function deletePiagam(Request $request)
    {
        $request->validate(['id' => 'required|integer']);

        $pg = \App\Models\Piagam::find($request->id);
        if (!$pg) {
            return response()->json(['success' => false, 'message' => 'Piagam tidak ditemukan.'], 404);
        }

        try {
            if ($pg->path && \Storage::disk('public')->exists($pg->path)) {
                \Storage::disk('public')->delete($pg->path);
            }
        } catch (\Throwable $e) {
            \Log::warning('Gagal hapus file piagam: ' . $e->getMessage());
        }

        $pg->delete();

        return response()->json(['success' => true, 'message' => 'Piagam berhasil dihapus.']);
    }

    public function getAvailableTankBlock(Request $request)
    {
        $blockSize = 100;

        $globalMin = (int) (\DB::table('settings')->where('key', 'tank_range_min')->value('value') ?? 1);
        $globalMax = (int) (\DB::table('settings')->where('key', 'tank_range_max')->value('value') ?? 1000);

        if ($globalMin < 1) {
            $globalMin = 1;
        }

        if ($globalMax < $globalMin) {
            return response()->json([
                'success' => false,
                'message' => 'Rentang global nomor tank tidak valid.',
            ], 422);
        }

        // Ambil semua nomor tank yang sudah dipakai.
        $usedSet = Ikan::whereNotNull('nomor_tank')
            ->pluck('nomor_tank')
            ->map(function ($n) {
                return (int) $n;
            })
            ->filter(function ($n) use ($globalMin, $globalMax) {
                return $n >= $globalMin && $n <= $globalMax;
            })
            ->flip()
            ->toArray();

        // Mulai dari blok 1–100, 101–200, 201–300, dst.
        // Kalau globalMin bukan 1, blok tetap mengikuti pola 1–100 tapi dicek hanya yang masuk batas global.
        $firstBlockStart = floor(($globalMin - 1) / $blockSize) * $blockSize + 1;

        $checkedBlocks = [];

        for ($blockStart = $firstBlockStart; $blockStart <= $globalMax; $blockStart += $blockSize) {
            $blockEnd = $blockStart + $blockSize - 1;

            $from = max($blockStart, $globalMin);
            $to   = min($blockEnd, $globalMax);

            if ($from > $to) {
                continue;
            }

            $availableNumbers = [];
            $usedCount = 0;

            for ($n = $from; $n <= $to; $n++) {
                if (isset($usedSet[$n])) {
                    $usedCount++;
                } else {
                    $availableNumbers[] = $n;
                }
            }

            $checkedBlocks[] = [
                'range' => $blockStart . '-' . $blockEnd,
                'checked_from' => $from,
                'checked_to' => $to,
                'used_count' => $usedCount,
                'available_count' => count($availableNumbers),
            ];

            // Jika blok ini masih punya nomor kosong, langsung return.
            // Jadi 101–200 hanya dicek kalau 1–100 sudah penuh.
            if (count($availableNumbers) > 0) {
                return response()->json([
                    'success' => true,
                    'range_label' => $blockStart . '-' . $blockEnd,
                    'checked_from' => $from,
                    'checked_to' => $to,
                    'global_min' => $globalMin,
                    'global_max' => $globalMax,
                    'used_count' => $usedCount,
                    'available_count' => count($availableNumbers),
                    'available_numbers' => $availableNumbers,
                    'checked_blocks' => $checkedBlocks,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'range_label' => null,
            'checked_from' => null,
            'checked_to' => null,
            'global_min' => $globalMin,
            'global_max' => $globalMax,
            'used_count' => count($usedSet),
            'available_count' => 0,
            'available_numbers' => [],
            'checked_blocks' => $checkedBlocks,
            'message' => 'Semua nomor tank dalam batas global sudah terisi.',
        ]);
    }

    public function editKategoriKelas(Request $request)
    {
        $request->validate([
            'ikan_id'           => 'required|exists:ikans,id',
            'nama_peserta'      => 'required|string|max:255',
            'jenis_keanggotaan' => 'required|in:perorangan,team',
            'detail_anggota'    => 'required|string|max:255',
            'kategori'          => 'required|string|max:255',
            'kelas'             => 'nullable|string|max:10',
            'nomor_tank'        => 'nullable|integer|min:1',
        ]);

        $ikan = Ikan::with('peserta')->find($request->ikan_id);

        if (!$ikan) {
            return response()->json([
                'success' => false,
                'message' => 'Data ikan tidak ditemukan.',
            ], 404);
        }

        $noKelasKategori = \App\Helpers\Taxonomy::noKelasNames();
        $kelas = in_array($request->kategori, $noKelasKategori, true) ? null : $request->kelas;

        if (!in_array($request->kategori, $noKelasKategori, true) && !$kelas) {
            return response()->json([
                'success' => false,
                'message' => 'Kelas wajib dipilih untuk kategori ini.',
            ], 422);
        }

        // Jika field nomor tank kosong, nomor lama dipertahankan.
        // Untuk ikan yang memang belum punya tank, hasilnya tetap null.
        $nomorTank = $request->filled('nomor_tank')
            ? (int) $request->nomor_tank
            : $ikan->nomor_tank;

        if ($nomorTank !== null) {
            $nomorTank = (int) $nomorTank;
        }

        try {
            \DB::transaction(function () use ($request, $ikan, $kelas, $nomorTank) {
                if ($nomorTank !== null) {
                    // EDIT MANUAL ADMIN:
                    // Boleh masuk ke rentang kategori/kelas mana pun.
                    // Syaratnya hanya:
                    // 1. Tidak melewati batas global.
                    // 2. Tidak dipakai ikan/peserta lain.
                    $globalMin = (int) (\DB::table('settings')->where('key', 'tank_range_min')->value('value') ?? 1);
                    $globalMax = (int) (\DB::table('settings')->where('key', 'tank_range_max')->value('value') ?? 1000);

                    if ($globalMin > $globalMax) {
                        throw new \Exception('Rentang global nomor tank tidak valid.');
                    }

                    if ($nomorTank < $globalMin || $nomorTank > $globalMax) {
                        throw new \Exception(
                            'Nomor tank ' . $nomorTank .
                            ' di luar batas global. Rentang global yang diperbolehkan: ' .
                            $globalMin . '–' . $globalMax . '.'
                        );
                    }

                    // Lock nomor tank yang sudah dipakai agar tidak dobel saat admin submit bersamaan.
                    $usedSet = Ikan::whereNotNull('nomor_tank')
                        ->where('id', '!=', $ikan->id)
                        ->lockForUpdate()
                        ->pluck('nomor_tank')
                        ->map(function ($n) {
                            return (int) $n;
                        })
                        ->flip()
                        ->toArray();

                    if (isset($usedSet[$nomorTank])) {
                        throw new \Exception(
                            'Nomor tank ' . $nomorTank . ' sudah dipakai peserta lain. Pilih nomor tank yang masih kosong.'
                        );
                    }
                }

                // Hanya update ikan yang sedang diedit.
                // Tidak update semua ikan milik peserta yang sama.
                $ikan->update([
                    'nama_peserta'      => $request->nama_peserta,
                    'jenis_keanggotaan' => $request->jenis_keanggotaan,
                    'detail_anggota'    => $request->detail_anggota,
                    'kategori'          => $request->kategori,
                    'kelas'             => $kelas,
                    'nomor_tank'        => $nomorTank,
                    'diubah_oleh'       => auth()->id(),
                ]);

                // Kelas scoring hanya untuk ikan ini saja.
                // ★ withMagang() — nilai magang pada ikan ini ikut dipindah kelasnya.
                Scoring::withMagang()->where('ikan_id', $ikan->id)->update([
                    'kelas' => $kelas,
                ]);
            });
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        if ($ikan->peserta && $ikan->peserta->user_id) {
            \Cache::forget('user_results_' . $ikan->peserta->user_id);
        }

        try {
            app()->terminating(function () {
                try {
                    $sync = app(\App\Services\SheetsSyncService::class);

                    if (!$sync->isReady()) {
                        return;
                    }

                    try { $sync->syncSemuaPeserta(); } catch (\Throwable $e) { \Log::error('Async-sync SemuaPeserta edit ikan: ' . $e->getMessage()); }
                    try { $sync->syncCnt(); } catch (\Throwable $e) { \Log::error('Async-sync CNT edit ikan: ' . $e->getMessage()); }
                    try { $sync->syncHasilJuri(); } catch (\Throwable $e) { \Log::error('Async-sync HasilJuri edit ikan: ' . $e->getMessage()); }
                    try { $sync->syncNilaiJuri(); } catch (\Throwable $e) { \Log::error('Async-sync NilaiJuri edit ikan: ' . $e->getMessage()); }
                } catch (\Throwable $e) {
                    \Log::error('Async-sync outer edit ikan: ' . $e->getMessage());
                }
            });
        } catch (\Throwable $e) {
            \Log::error('Gagal register async sync edit ikan: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Data peserta, kategori, kelas, dan nomor tank berhasil diperbarui.',
        ]);
    }

    public function resetAllJuriAssignments()
    {
        $deleted = \App\Models\JuriAssignment::count();
        \App\Models\JuriAssignment::query()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Semua penugasan juri telah direset (' . $deleted . ' kombinasi dihapus). Setiap juri kini menunggu pengaturan ulang.',
        ]);
    }

    /* ═══════════════════════════════════════════
       KELOLA JURI — PENUGASAN KATEGORI & KELAS
       ═══════════════════════════════════════════ */
    public function getJuriAssignments()
    {
        // ★ JURI MAGANG: ikut muncul di KELOLA JURI agar admin bisa menugaskan
        //   kategori/kelas untuk magang (magang pakai gating penugasan yang sama).
        $juris = User::whereIn('role', ['juri', 'juri_magang'])->orderBy('name')->get(['id', 'name', 'email', 'role']);

        $assignments = \App\Models\JuriAssignment::all()->groupBy('juri_id');

        $data = $juris->map(function ($j) use ($assignments) {
            $rows = $assignments->get($j->id, collect());
            return [
                'id'          => $j->id,
                'name'        => $j->name,
                'email'       => $j->email,
                'role'        => $j->role, // ★ 'juri' | 'juri_magang'
                'assignments' => $rows->map(fn ($r) => [
                    'kategori' => $r->kategori,
                    'kelas'    => $r->kelas, // null = seluruh kelas / kategori tanpa kelas
                ])->values(),
            ];
        });

        return response()->json(['juris' => $data]);
    }

    public function saveJuriAssignments(Request $request)
    {
        $request->validate([
            'juri_id'                => 'required|exists:users,id',
            'assignments'            => 'array',
            'assignments.*.kategori' => 'required|string|max:255',
            'assignments.*.kelas'    => 'nullable|string|max:10',
        ]);

        $juri = User::find($request->json('juri_id'));
        // ★ JURI MAGANG: magang juga boleh ditugaskan kategori/kelas (pelatihan).
        if (!$juri || !in_array($juri->role, ['juri', 'juri_magang'])) {
            return response()->json(['success' => false, 'message' => 'User yang dipilih bukan Juri/Juri Magang.'], 422);
        }

        $noKelas = \App\Helpers\Taxonomy::noKelasNames();

        $items = collect($request->json('assignments') ?? [])
            ->map(function ($a) use ($noKelas) {
                $kat   = trim((string) ($a['kategori'] ?? ''));
                $kelas = isset($a['kelas']) ? trim((string) $a['kelas']) : '';
                // Kategori tanpa kelas dipaksa null.
                if (in_array($kat, $noKelas, true)) {
                    $kelas = null;
                }
                return ['kategori' => $kat, 'kelas' => ($kelas === '' ? null : $kelas)];
            })
            ->filter(fn ($a) => $a['kategori'] !== '')
            ->unique(fn ($a) => $a['kategori'] . '|' . ($a['kelas'] ?? ''))
            ->values();

        \DB::transaction(function () use ($juri, $items) {
            \App\Models\JuriAssignment::where('juri_id', $juri->id)->delete();
            foreach ($items as $it) {
                \App\Models\JuriAssignment::create([
                    'juri_id'  => $juri->id,
                    'kategori' => $it['kategori'],
                    'kelas'    => $it['kelas'],
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Penugasan juri "' . $juri->name . '" berhasil disimpan (' . $items->count() . ' kombinasi).',
            'count'   => $items->count(),
        ]);
    }
    /* ═══════════════════════════════════════════
       MODUL 1 — PENGATURAN PENILAIAN (SCORING POINT CONFIG)
       Hanya mengatur NILAI bobot & persentase. Rumus PointCalculator tidak berubah.
       ═══════════════════════════════════════════ */
    public function getScoringConfigs()
    {
        $configs = ScoringPointConfig::orderBy('kategori')->get();

        return response()->json(['configs' => $configs]);
    }

    public function saveScoringConfig(Request $request)
    {
        $numeric = ['nullable', 'numeric', 'min:0'];

        $data = $request->validate([
            'kategori'                      => 'required|string|max:255',
            'overall_bobot'                 => $numeric,
            'overall_point'                 => $numeric,
            'head_bobot'                    => $numeric,
            'head_size_pct'                 => $numeric,
            'head_bentuk_k_pct'             => $numeric,
            'face_bobot'                    => $numeric,
            'face_face_pct'                 => $numeric,
            'body_bobot'                    => $numeric,
            'body_bentuk_pct'               => $numeric,
            'body_proposional_pct'          => $numeric,
            'body_pangkal_pct'              => $numeric,
            'marking_bobot'                 => $numeric,
            'marking_fullness_pct'          => $numeric,
            'marking_contrast_pct'          => $numeric,
            'marking_bentuk_pct'            => $numeric,
            'pearl_bobot'                   => $numeric,
            'pearl_shinning_pct'            => $numeric,
            'pearl_fullnes_pct'             => $numeric,
            'pearl_bentuk_pearl_pct'        => $numeric,
            'color_bobot'                   => $numeric,
            'color_komposisi_pct'           => $numeric,
            'color_kecerahan_pct'           => $numeric,
            'color_fullness_colour_pct'     => $numeric,
            'finnage_bobot'                 => $numeric,
            'finnage_bentuk_sirip_ekor_pct' => $numeric,
            'finnage_kecerahan_pct'         => $numeric,
        ]);

        $kategori = $data['kategori'];
        unset($data['kategori']);

        // Kolom kosong dianggap 0 supaya rumus tetap aman (tidak ada null masuk perkalian).
        foreach ($data as $k => $v) {
            $data[$k] = ($v === null || $v === '') ? 0 : $v;
        }

        $cfg = ScoringPointConfig::updateOrCreate(
            ['kategori' => $kategori],
            $data
        );
        // ★ Perbarui daftar rumus agar formula kategori ini tersedia untuk kategori lain.
        $presets = $this->loadFormulaPresets();
        $presets[$kategori] = $data;
        $this->saveFormulaPresets($presets);

        return response()->json([
            'success' => true,
            'message' => 'Konfigurasi penilaian kategori "' . $kategori . '" berhasil disimpan.',
            'config'  => $cfg,
        ]);
    }

    /* ═══════════════════════════════════════════
       MODUL 2 — KELOLA KATEGORI & KELAS
       ═══════════════════════════════════════════ */
    public function getTaxonomy()
    {
        $presets = array_keys($this->loadFormulaPresets());
        sort($presets);

        return response()->json([
            'categories' => \App\Helpers\Taxonomy::categories(), // [{name, uses_kelas}]
            'classes'    => \App\Helpers\Taxonomy::classNames(),
            'presets'    => $presets,
        ]);
    }

    public function addCategory(Request $request)
    {
        $data = $request->validate([
            'name'       => 'required|string|max:255|unique:contest_categories,name',
            'uses_kelas' => 'nullable|boolean',
            'copy_from'  => 'nullable|string|max:255',
        ]);
        $usesKelas = $request->boolean('uses_kelas', true);
        $copyFrom  = trim((string) $request->input('copy_from', ''));
        $maxUrutan = (int) \App\Models\ContestCategory::max('urutan');

        $presets = $this->loadFormulaPresets();
        $copied  = ($copyFrom !== '' && isset($presets[$copyFrom]));

        \DB::transaction(function () use ($data, $usesKelas, $maxUrutan, $copyFrom, $presets, $copied) {
            \App\Models\ContestCategory::create([
                'name'       => $data['name'],
                'uses_kelas' => $usesKelas,
                'urutan'     => $maxUrutan + 1,
            ]);

            if ($copied) {
                ScoringPointConfig::updateOrCreate(['kategori' => $data['name']], $presets[$copyFrom]);
            } else {
                ScoringPointConfig::firstOrCreate(['kategori' => $data['name']]); // rumus baru (kosong)
            }
        });

        // Daftarkan rumus kategori baru ke daftar rumus (agar tersedia untuk kategori lain).
        $cfg = ScoringPointConfig::where('kategori', $data['name'])->first();
        if ($cfg) {
            $vals = [];
            foreach ($this->scoringConfigColumns() as $c) { $vals[$c] = $cfg->{$c} ?? 0; }
            $presets[$data['name']] = $vals;
            $this->saveFormulaPresets($presets);
        }

        \App\Helpers\Taxonomy::flush();

        return response()->json([
            'success' => true,
            'message' => 'Kategori "' . $data['name'] . '" ditambahkan' .
                ($copied ? ' dengan meniru rumus "' . $copyFrom . '".' : ' dengan rumus baru (kosong).') .
                ' Cek / setel bobot point di menu Pengaturan Penilaian.',
        ]);
    }

    public function renameCategory(Request $request)
    {
        $data = $request->validate([
            'old_name' => 'required|string|max:255',
            'new_name' => 'required|string|max:255',
        ]);
        $old = trim($data['old_name']);
        $new = trim($data['new_name']);

        $cat = \App\Models\ContestCategory::where('name', $old)->first();
        if (!$cat) {
            return response()->json(['success' => false, 'message' => 'Kategori lama tidak ditemukan.'], 404);
        }
        if ($new === $old) {
            return response()->json(['success' => true, 'message' => 'Tidak ada perubahan nama.']);
        }
        if (\App\Models\ContestCategory::where('name', $new)->exists()) {
            return response()->json(['success' => false, 'message' => 'Nama kategori "' . $new . '" sudah dipakai.'], 422);
        }

        \DB::transaction(function () use ($cat, $old, $new) {
            Ikan::where('kategori', $old)->update(['kategori' => $new]);
            ScoringPointConfig::where('kategori', $old)->update(['kategori' => $new]);
            \App\Models\JuriAssignment::where('kategori', $old)->update(['kategori' => $new]);
            $usesKelas = (bool) $cat->uses_kelas;
            $cat->update(['name' => $new]);
            $this->renameCategoryInTankRanges($old, $new, !$usesKelas);
            $presets = $this->loadFormulaPresets();
            if (isset($presets[$old])) { $presets[$new] = $presets[$old]; unset($presets[$old]); $this->saveFormulaPresets($presets); }
        });

        \App\Helpers\Taxonomy::flush();

        return response()->json([
            'success' => true,
            'message' => 'Kategori "' . $old . '" diubah menjadi "' . $new . '". Data ikan, konfigurasi point, penugasan juri, dan rentang tank ikut diperbarui.',
        ]);
    }

    public function applyCategoryFormula(Request $request)
    {
        $data = $request->validate([
            'name'      => 'required|string|max:255',
            'copy_from' => 'required|string|max:255',
        ]);
        $target = trim($data['name']);
        $source = trim($data['copy_from']);

        if (!\App\Models\ContestCategory::where('name', $target)->exists()) {
            return response()->json(['success' => false, 'message' => 'Kategori tujuan tidak ditemukan.'], 404);
        }

        $presets = $this->loadFormulaPresets();
        if (!isset($presets[$source])) {
            return response()->json(['success' => false, 'message' => 'Rumus "' . $source . '" tidak ditemukan.'], 404);
        }

        // Salin nilai PRESET ke config kategori tujuan. Preset sumber tidak berubah.
        ScoringPointConfig::updateOrCreate(['kategori' => $target], $presets[$source]);

        return response()->json([
            'success' => true,
            'message' => 'Kategori "' . $target . '" sekarang memakai rumus "' . $source . '". Semua ikan kategori "' . $target . '" otomatis dihitung ulang.',
        ]);
    }

    public function toggleCategoryKelas(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:255']);
        $cat = \App\Models\ContestCategory::where('name', $data['name'])->first();
        if (!$cat) {
            return response()->json(['success' => false, 'message' => 'Kategori tidak ditemukan.'], 404);
        }
        if (Ikan::where('kategori', $cat->name)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak bisa mengubah mode kelas: sudah ada ikan terdaftar pada kategori "' . $cat->name . '". Mode kelas hanya bisa diubah saat kategori masih kosong.',
            ], 422);
        }

        $cat->update(['uses_kelas' => !$cat->uses_kelas]);
        \App\Helpers\Taxonomy::flush();

        return response()->json([
            'success'    => true,
            'uses_kelas' => (bool) $cat->uses_kelas,
            'message'    => 'Mode kategori "' . $cat->name . '" diubah menjadi ' . ($cat->uses_kelas ? 'MEMAKAI kelas' : 'TANPA kelas') . '.',
        ]);
    }

    public function deleteCategory(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:255']);
        $cat = \App\Models\ContestCategory::where('name', $data['name'])->first();
        if (!$cat) {
            return response()->json(['success' => false, 'message' => 'Kategori tidak ditemukan.'], 404);
        }

        $jumlahIkan = Ikan::where('kategori', $cat->name)->count();
        if ($jumlahIkan > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Kategori "' . $cat->name . '" tidak bisa dihapus karena masih ada ' . $jumlahIkan . ' ikan terdaftar. Pindahkan atau hapus ikan tersebut lebih dulu.',
            ], 422);
        }

        \DB::transaction(function () use ($cat) {
            ScoringPointConfig::where('kategori', $cat->name)->delete();
            \App\Models\JuriAssignment::where('kategori', $cat->name)->delete();
            $this->deleteCategoryFromTankRanges($cat->name, !$cat->uses_kelas);
            $presets = $this->loadFormulaPresets();
            if (isset($presets[$cat->name])) { unset($presets[$cat->name]); $this->saveFormulaPresets($presets); }
            $cat->delete();
        });

        \App\Helpers\Taxonomy::flush();

        return response()->json(['success' => true, 'message' => 'Kategori "' . $cat->name . '" berhasil dihapus.']);
    }

    public function addClass(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:10|unique:contest_classes,name']);
        $maxUrutan = (int) \App\Models\ContestClass::max('urutan');
        \App\Models\ContestClass::create(['name' => trim($data['name']), 'urutan' => $maxUrutan + 1]);
        \App\Helpers\Taxonomy::flush();

        return response()->json(['success' => true, 'message' => 'Kelas "' . $data['name'] . '" ditambahkan.']);
    }

    public function renameClass(Request $request)
    {
        $data = $request->validate([
            'old_name' => 'required|string|max:10',
            'new_name' => 'required|string|max:10',
        ]);
        $old = trim($data['old_name']);
        $new = trim($data['new_name']);

        $cls = \App\Models\ContestClass::where('name', $old)->first();
        if (!$cls) {
            return response()->json(['success' => false, 'message' => 'Kelas lama tidak ditemukan.'], 404);
        }
        if ($new === $old) {
            return response()->json(['success' => true, 'message' => 'Tidak ada perubahan nama.']);
        }
        if (\App\Models\ContestClass::where('name', $new)->exists()) {
            return response()->json(['success' => false, 'message' => 'Nama kelas "' . $new . '" sudah dipakai.'], 422);
        }

        \DB::transaction(function () use ($cls, $old, $new) {
            Ikan::where('kelas', $old)->update(['kelas' => $new]);
            Scoring::withMagang()->where('kelas', $old)->update(['kelas' => $new]); // ★ withMagang — baris magang ikut di-rename
            \App\Models\JuriAssignment::where('kelas', $old)->update(['kelas' => $new]);
            $cls->update(['name' => $new]);
            $this->renameClassInTankRanges($old, $new);
        });

        \App\Helpers\Taxonomy::flush();

        return response()->json([
            'success' => true,
            'message' => 'Kelas "' . $old . '" diubah menjadi "' . $new . '". Data ikan, nilai, penugasan juri, dan rentang tank ikut diperbarui.',
        ]);
    }

    public function deleteClass(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:10']);
        $cls = \App\Models\ContestClass::where('name', $data['name'])->first();
        if (!$cls) {
            return response()->json(['success' => false, 'message' => 'Kelas tidak ditemukan.'], 404);
        }

        $jumlahIkan = Ikan::where('kelas', $cls->name)->count();
        if ($jumlahIkan > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Kelas "' . $cls->name . '" tidak bisa dihapus karena masih ada ' . $jumlahIkan . ' ikan terdaftar.',
            ], 422);
        }

        \DB::transaction(function () use ($cls) {
            \App\Models\JuriAssignment::where('kelas', $cls->name)->delete();
            $this->deleteClassFromTankRanges($cls->name);
            $cls->delete();
        });

        \App\Helpers\Taxonomy::flush();

        return response()->json(['success' => true, 'message' => 'Kelas "' . $cls->name . '" berhasil dihapus.']);
    }

    /* ─── Cascade JSON rentang tank (settings: tank_class_ranges) ─── */
    private function loadTankRangesArray(): array
    {
        $raw = \DB::table('settings')->where('key', 'tank_class_ranges')->value('value');
        $arr = json_decode($raw ?? '', true);
        return is_array($arr) ? $arr : [];
    }

    /* ─── Daftar rumus (preset) ─── */
    private function scoringConfigColumns(): array
    {
        return [
            'overall_bobot','overall_point',
            'head_bobot','head_size_pct','head_bentuk_k_pct',
            'face_bobot','face_face_pct',
            'body_bobot','body_bentuk_pct','body_proposional_pct','body_pangkal_pct',
            'marking_bobot','marking_fullness_pct','marking_contrast_pct','marking_bentuk_pct',
            'pearl_bobot','pearl_shinning_pct','pearl_fullnes_pct','pearl_bentuk_pearl_pct',
            'color_bobot','color_komposisi_pct','color_kecerahan_pct','color_fullness_colour_pct',
            'finnage_bobot','finnage_bentuk_sirip_ekor_pct','finnage_kecerahan_pct',
        ];
    }

    private function loadFormulaPresets(): array
    {
        $raw = \DB::table('settings')->where('key', 'formula_presets')->value('value');
        $arr = json_decode($raw ?? '', true);
        if (!is_array($arr)) $arr = [];

        // Seed sekali dari config kategori yang ada sekarang.
        if (empty($arr)) {
            $cols = $this->scoringConfigColumns();
            foreach (ScoringPointConfig::all() as $cfg) {
                $preset = [];
                foreach ($cols as $c) { $preset[$c] = $cfg->{$c} ?? 0; }
                $arr[$cfg->kategori] = $preset;
            }
            if (!empty($arr)) $this->saveFormulaPresets($arr);
        }
        return $arr;
    }

    private function saveFormulaPresets(array $arr): void
    {
        \DB::table('settings')->updateOrInsert(
            ['key' => 'formula_presets'],
            ['value' => json_encode($arr), 'updated_at' => now()]
        );
    }

    private function saveTankRangesArray(array $arr): void
    {
        \DB::table('settings')->updateOrInsert(
            ['key' => 'tank_class_ranges'],
            ['value' => json_encode($arr), 'updated_at' => now()]
        );
    }

    private function renameCategoryInTankRanges(string $old, string $new, bool $isNoKelas): void
    {
        $arr = $this->loadTankRangesArray();
        if (empty($arr)) return;

        foreach ($arr as $topKey => &$entry) {
            if (isset($entry['kategori']) && is_array($entry['kategori']) && array_key_exists($old, $entry['kategori'])) {
                $entry['kategori'][$new] = $entry['kategori'][$old];
                unset($entry['kategori'][$old]);
            }
        }
        unset($entry);

        if ($isNoKelas && array_key_exists($old, $arr)) {
            $arr[$new] = $arr[$old];
            unset($arr[$old]);
        }

        $this->saveTankRangesArray($arr);
    }

    private function deleteCategoryFromTankRanges(string $name, bool $isNoKelas): void
    {
        $arr = $this->loadTankRangesArray();
        if (empty($arr)) return;

        foreach ($arr as $topKey => &$entry) {
            if (isset($entry['kategori']) && is_array($entry['kategori'])) {
                unset($entry['kategori'][$name]);
            }
        }
        unset($entry);

        if ($isNoKelas) {
            unset($arr[$name]);
        }

        $this->saveTankRangesArray($arr);
    }

    private function renameClassInTankRanges(string $old, string $new): void
    {
        $arr = $this->loadTankRangesArray();
        if (array_key_exists($old, $arr)) {
            $arr[$new] = $arr[$old];
            unset($arr[$old]);
            $this->saveTankRangesArray($arr);
        }
    }

    private function deleteClassFromTankRanges(string $name): void
    {
        $arr = $this->loadTankRangesArray();
        if (array_key_exists($name, $arr)) {
            unset($arr[$name]);
            $this->saveTankRangesArray($arr);
        }
    }
}