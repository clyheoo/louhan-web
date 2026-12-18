<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JuriController;
use App\Http\Controllers\GrandJuriController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\SheetsSyncController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\AdminWebsiteController;
use App\Http\Controllers\ChatbotController;

// LANDING PAGE ROUTE
Route::get('/', [LandingPageController::class, 'index'])->name('landing.home');
Route::get('/api/landing/live-stats', [LandingPageController::class, 'getLiveStats']);

/* ═══════════════════════════════════════════
   CHATBOT RAG (READ-ONLY) — hanya menjawab info lomba.
   Tidak menyentuh database/nilai/user sama sekali.
   ═══════════════════════════════════════════ */
Route::get('/api/chatbot/ping', [ChatbotController::class, 'ping']);
Route::post('/api/chatbot/ask', [ChatbotController::class, 'ask'])->middleware('throttle:10,1');

require __DIR__.'/auth.php';

/* ═══════════════════════════════════════════
   DASHBOARD UTAMA
   ═══════════════════════════════════════════ */
Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('auth')->name('dashboard');
Route::get('/hasil-juara', [DashboardController::class, 'hasilJuara'])->middleware('auth')->name('hasil-juara');

/* ═══════════════════════════════════════════
   API REGISTRASI & UNDIAN
   ═══════════════════════════════════════════ */
Route::middleware('auth')->group(function () {
    Route::post('/api/registrasi-peserta', [DashboardController::class, 'storePeserta'])->name('store.registrasi');
    Route::post('/api/tambah-ikan', [DashboardController::class, 'storeIkan'])->name('store.ikan');
    Route::get('/api/peserta-belum-tidak', [DashboardController::class, 'getPesertaBelumDapatTank'])->name('api.peserta.belum.tank');
    Route::post('/api/acak-nomor-tank-admin', [DashboardController::class, 'acakNomorTankAdmin'])->name('api.acak.tank.admin');
    Route::post('/api/acak-nomor-tank-user', [DashboardController::class, 'acakNomorTankUser'])->name('api.acak.tank.user');
    Route::post('/api/user/import-ikan', [DashboardController::class, 'importIkanUser'])->name('api.user.import.ikan');
    Route::get('/api/user/import-template', [DashboardController::class, 'downloadUserImportTemplate'])->name('api.user.import.template');
    Route::get('/api/user/my-ikans', [DashboardController::class, 'getMyIkans']);
    Route::get('/foto-ikan/{foto}', [DashboardController::class, 'serveFoto'])->name('foto.ikan');
    Route::get('/api/user/ikan-foto/{id}', [DashboardController::class, 'ikanFotoInfo']);
    Route::get('/api/user/public-results', [DashboardController::class, 'getPublicResults']);
    Route::get('/api/user/nominasi-results', [DashboardController::class, 'getNominasiResults']); // ★ hasil nominasi utk peserta
    Route::get('/api/user/my-piagam', [DashboardController::class, 'getMyPiagam']);
    Route::get('/piagam/{id}', [DashboardController::class, 'servePiagam'])->name('piagam.serve');
    Route::post('/api/toggle-team-champion-ikan', [DashboardController::class, 'toggleTeamChampionIkan'])->name('api.toggle.team_champion');
    Route::post('/api/submit-team-champion-ikan', [DashboardController::class, 'submitTeamChampionIkan'])->name('api.submit.team_champion');
    Route::post('/api/toggle-mvp-ikan', [DashboardController::class, 'toggleMvpIkan'])->name('api.toggle.mvp');
    Route::post('/api/submit-mvp-ikan', [DashboardController::class, 'submitMvpIkan'])->name('api.submit.mvp');
});

/* ═══════════════════════════════════════════
   JURI
   ═══════════════════════════════════════════ */
Route::middleware('auth')->group(function () {
    Route::get('/api/juri/data', [JuriController::class, 'getJuriData']);
    Route::post('/api/juri/simpan-nilai', [JuriController::class, 'simpanNilai']);
    Route::post('/api/juri/update-nilai', [JuriController::class, 'updateNilai']);       // REVISI
    Route::post('/api/juri/kirim-ke-grand', [JuriController::class, 'kirimKeGrandJuri']);
    Route::get('/api/juri/point-ranking', [JuriController::class, 'getPointRanking']);   // RANKING ANONIM
    Route::get('/api/juri/nominasi-status', [JuriController::class, 'getNominasiStatus']);
    Route::get('/api/juri/tanks-nominasi', [JuriController::class, 'getTanksForNominasi']);
    Route::post('/api/juri/submit-nominasi', [JuriController::class, 'submitNominasi']);
    Route::post('/api/juri/cancel-nominasi', [JuriController::class, 'cancelNominasi']);

    // ★ FOTO IKAN — dikelola oleh juri (menggantikan upload user)
    Route::get('/api/juri/foto-tanks', [JuriController::class, 'getFotoTanks']);
    Route::get('/api/juri/ikan-foto/{id}', [JuriController::class, 'getIkanFoto']);
    Route::post('/api/juri/upload-foto', [JuriController::class, 'uploadFoto']);
});

Route::get('/juri', function () {
    return view('dashboard.juri');
})->middleware('auth')->name('juri.index');

/* ═══════════════════════════════════════════
   GRAND JURI ( semua route di sini, TANPA duplikat )
   ═══════════════════════════════════════════ */
Route::middleware('auth')->group(function () {
    Route::get('/grand-juri', [GrandJuriController::class, 'index'])->name('grand-juri.index');
    Route::get('/api/grand-juri/stats', [GrandJuriController::class, 'getStats']);
    Route::get('/api/grand-juri/peserta', [GrandJuriController::class, 'getPeserta']);
    Route::get('/api/grand-juri/juri-summary', [GrandJuriController::class, 'getJuriSummary']);
    Route::post('/api/grand-juri/edit-nilai', [GrandJuriController::class, 'editNilai']);
    Route::get('/api/grand-juri/juri-peserta', [GrandJuriController::class, 'getJuriPeserta']);
    Route::get('/api/grand-juri/rincian-detail', [GrandJuriController::class, 'getRincianDetail']);
    Route::get('/api/grand-juri/ikan-foto/{id}', [GrandJuriController::class, 'getIkanFoto']); // ★ lihat foto (read-only)
    Route::get('/api/grand-juri/all-fotos', [GrandJuriController::class, 'getAllFotos']); // ★ galeri foto read-only
    Route::get('/api/grand-juri/plot-status', [GrandJuriController::class, 'getPlotStatus']);
    Route::post('/api/grand-juri/kunci-nilai', [GrandJuriController::class, 'kunciNilai']);
    Route::get('/api/grand-juri/mvp-ikan', [GrandJuriController::class, 'getMvpIkan']);
    Route::post('/api/grand-juri/add-bonus', [GrandJuriController::class, 'addBonus']);
    Route::post('/api/grand-juri/remove-bonus', [GrandJuriController::class, 'removeBonus']);
    Route::get('/api/grand-juri/point-ranking', [GrandJuriController::class, 'getPointRanking']);
    Route::get('/api/grand-juri/export', [GrandJuriController::class, 'exportExcel']);
    Route::get('/api/admin/export', [AdminDashboardController::class, 'exportExcel']);
    Route::get('/api/scoring-point-configs', [GrandJuriController::class, 'getPointConfigs']);
});

/* ═══════════════════════════════════════════
   GRAND JURI — NOMINASI REVIEW
   ═══════════════════════════════════════════ */
Route::middleware('auth')->group(function () {
    Route::get('/grand-juri/nominasi', [GrandJuriController::class, 'nominasiIndex'])->name('grand-juri.nominasi');
    Route::get('/api/grand-juri/nominasi', [GrandJuriController::class, 'getNominasi']);
    Route::post('/api/grand-juri/nominasi-review', [GrandJuriController::class, 'reviewNominasi']);
    Route::get('/api/grand-juri/nominasi-history', [GrandJuriController::class, 'getNominasiHistory']);
    Route::get('/api/grand-juri/late-ikan', [GrandJuriController::class, 'getLateIkan']);
    Route::post('/api/grand-juri/late-ikan-review', [GrandJuriController::class, 'reviewLateIkan']);
    Route::post('/api/grand-juri/kunci-semua', [GrandJuriController::class, 'kunciSemua']);
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::post('/api/admin/add-bonus', [AdminDashboardController::class, 'addBonus']);
    Route::post('/api/admin/remove-bonus', [AdminDashboardController::class, 'removeBonus']);
    Route::get('/api/admin/bonus-types',         [AdminDashboardController::class, 'bonusTypeIndex']);
    Route::post('/api/admin/bonus-types',        [AdminDashboardController::class, 'bonusTypeStore']);
    Route::delete('/api/admin/bonus-types/{id}', [AdminDashboardController::class, 'bonusTypeDestroy']);
    Route::post('/api/admin/bonus-types/{id}', [AdminDashboardController::class, 'bonusTypeUpdate']);
});

/* ═══════════════════════════════════════════
   ADMIN ONLY
   ═══════════════════════════════════════════ */
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/api/admin/dashboard-stats', [AdminDashboardController::class, 'getDashboardStats']);
    Route::post('/api/admin/toggle-scoring-lock', [AdminDashboardController::class, 'toggleScoringLock']);
    Route::get('/api/admin/scoring-status', [AdminDashboardController::class, 'getScoringStatus']);
    Route::get('/api/admin/scoring-data', [AdminDashboardController::class, 'getScoringData']);
    Route::get('/api/admin/available-tank-block', [AdminDashboardController::class, 'getAvailableTankBlock']);
    Route::post('/api/admin/edit-kategori-kelas', [AdminDashboardController::class, 'editKategoriKelas']);
    Route::get('/api/admin/scoring-configs', [AdminDashboardController::class, 'getScoringConfigs']);
    Route::post('/api/admin/scoring-config', [AdminDashboardController::class, 'saveScoringConfig']);
    Route::get('/api/admin/taxonomy', [AdminDashboardController::class, 'getTaxonomy']);
    Route::post('/api/admin/category/add', [AdminDashboardController::class, 'addCategory']);
    Route::post('/api/admin/category/rename', [AdminDashboardController::class, 'renameCategory']);
    Route::post('/api/admin/category/toggle-kelas', [AdminDashboardController::class, 'toggleCategoryKelas']);
    Route::post('/api/admin/category/delete', [AdminDashboardController::class, 'deleteCategory']);
    Route::post('/api/admin/category/apply-formula', [AdminDashboardController::class, 'applyCategoryFormula']);
    Route::post('/api/admin/class/add', [AdminDashboardController::class, 'addClass']);
    Route::post('/api/admin/class/rename', [AdminDashboardController::class, 'renameClass']);
    Route::post('/api/admin/class/delete', [AdminDashboardController::class, 'deleteClass']);
    Route::post('/api/admin/create-user', [AdminDashboardController::class, 'createUser']);
    Route::post('/api/admin/change-role', [AdminDashboardController::class, 'changeRole']);
    Route::post('/api/admin/delete-user', [AdminDashboardController::class, 'deleteUser']);
    Route::post('/api/admin/register-peserta-ikan', [AdminDashboardController::class, 'registerPesertaIkan']);
    Route::post('/api/admin/delete-ikan', [AdminDashboardController::class, 'deleteIkan']);
    Route::post('/api/admin/bulk-delete-ikan', [AdminDashboardController::class, 'bulkDeleteIkan']);
    Route::post('/api/admin/reset-participants', [AdminDashboardController::class, 'resetAllParticipants']);
    Route::get('/api/admin/get-peserta-by-user', [AdminDashboardController::class, 'getPesertaByUser']);
    Route::get('/api/admin/user-peserta-detail', [AdminDashboardController::class, 'getUserPesertaDetail']);
    Route::post('/api/admin/update-peserta-data', [AdminDashboardController::class, 'updatePesertaData']);
    Route::get('/api/list-users', [DashboardController::class, 'getListUsers'])->name('api.list.users');
    Route::post('/api/update-password', [DashboardController::class, 'updatePasswordUser'])->name('api.update.password');
    Route::post('/api/toggle-role', [DashboardController::class, 'toggleRoleUser'])->name('api.toggle.role');
    Route::get('/api/tank-range-global', [AdminDashboardController::class, 'getTankRangeGlobal']);
    Route::post('/api/admin/tank-range-global', [AdminDashboardController::class, 'setTankRangeGlobal']);
    Route::get('/api/admin/team-champion-ikan', [AdminDashboardController::class, 'getTeamChampionIkan']);
    Route::post('/api/admin/toggle-team-champion-registration', [AdminDashboardController::class, 'toggleTeamChampionRegistration']);
    Route::get('/api/admin/team-champion-status', [AdminDashboardController::class, 'getTeamChampionStatus']);
    Route::post('/api/admin/team-champion-registration-max', [AdminDashboardController::class, 'setTeamChampionRegistrationMax']);
    Route::get('/api/admin/team-champion-submitted-peserta', [AdminDashboardController::class, 'getTeamChampionSubmittedPeserta']);
    Route::post('/api/admin/unlock-team-champion-peserta', [AdminDashboardController::class, 'unlockTeamChampionPeserta']);
    Route::post('/api/admin/delete-team-champion-ikan', [AdminDashboardController::class, 'deleteTeamChampionIkan']);
    Route::get('/api/admin/mvp-ikan', [AdminDashboardController::class, 'getMvpIkan']);
    Route::get('/api/admin/mvp-ikan-data', [AdminDashboardController::class, 'getMvpIkanData']);
    Route::post('/api/admin/toggle-mvp-registration', [AdminDashboardController::class, 'toggleMvpRegistration']);
    Route::post('/api/admin/toggle-mvp-feature', [AdminDashboardController::class, 'toggleMvpFeature']);
    Route::post('/api/admin/toggle-team-champion-feature', [AdminDashboardController::class, 'toggleTeamChampionFeature']);
    Route::get('/api/admin/mvp-status', [AdminDashboardController::class, 'getMvpStatus']);
    Route::post('/api/admin/mvp-registration-max', [AdminDashboardController::class, 'setMvpRegistrationMax']);
    // ★ MVP GELOMBANG — beri akses pengiriman MVP tambahan per peserta
    Route::post('/api/admin/mvp-extra-round', [AdminDashboardController::class, 'grantMvpExtraRound']);
    Route::post('/api/admin/toggle-undian-registration', [AdminDashboardController::class, 'toggleUndianRegistration']);
    Route::get('/api/admin/undian-status', [AdminDashboardController::class, 'getUndianStatus']);
    Route::post('/api/admin/toggle-profil-lock', [AdminDashboardController::class, 'toggleProfilLock']);
    Route::get('/api/admin/profil-lock-status', [AdminDashboardController::class, 'getProfilLockStatus']);
    Route::post('/api/admin/toggle-foto-replace', [AdminDashboardController::class, 'toggleFotoReplace']);
    Route::get('/api/admin/foto-replace-status', [AdminDashboardController::class, 'getFotoReplaceStatus']);
    Route::post('/api/admin/set-tank-manual', [AdminDashboardController::class, 'setTankManual']);
    Route::post('/api/admin/toggle-random-fill', [AdminDashboardController::class, 'toggleRandomFill']);
    Route::get('/api/admin/random-fill-status', [AdminDashboardController::class, 'getRandomFillStatus']);
    Route::post('/api/admin/foto-replace-target', [AdminDashboardController::class, 'setFotoReplaceTarget']);
    Route::get('/api/admin/ikan-fotos/{id}', [AdminDashboardController::class, 'getIkanFotos']);
    Route::post('/api/admin/delete-foto', [AdminDashboardController::class, 'deleteFoto']);
    Route::get('/api/admin/all-fotos', [AdminDashboardController::class, 'getAllFotos']); // ★ galeri foto juri (read-only)
    Route::post('/api/admin/request-reupload', [AdminDashboardController::class, 'requestReupload']); // ★ minta upload ulang
    Route::post('/api/admin/upload-foto', [AdminDashboardController::class, 'uploadFotoAdmin']);      // ★ admin upload/ganti
    Route::post('/api/admin/delete-mvp-ikan', [AdminDashboardController::class, 'deleteMvpIkan']);
    Route::get('/api/admin/mvp-submitted-peserta', [AdminDashboardController::class, 'getMvpSubmittedPeserta']);
    Route::post('/api/admin/unlock-mvp-peserta', [AdminDashboardController::class, 'unlockMvpPeserta']);
    Route::post('/api/admin/import-excel', [AdminDashboardController::class, 'importExcel']);
    Route::post('/api/admin/import-to-user', [DashboardController::class, 'importIkanToUser']);
    Route::get('/api/admin/import-template', [AdminDashboardController::class, 'downloadImportTemplate']);
    Route::get('/api/admin/stat-detail', [AdminDashboardController::class, 'getStatDetail']);
    Route::get('/api/admin/point-ranking', [AdminDashboardController::class, 'getPointRanking']);
    Route::post('/api/admin/submit-nominasi', [AdminDashboardController::class, 'submitAdminNominasi']);
    Route::post('/api/admin/update-nominasi-defect', [AdminDashboardController::class, 'updateNominasiDefect']);
    Route::get('/api/admin/tanks-nominasi-tersedia', [AdminDashboardController::class, 'getTanksTersediaUntukNominasi']);
    Route::get('/api/admin/jumbo-scored-ikans', [AdminDashboardController::class, 'getJumboScoredIkans']);
    Route::post('/api/admin/calc-jumbo-point', [AdminDashboardController::class, 'calcJumboPoint']);
    Route::post('/api/admin/reset-rejected-nominasi', [AdminDashboardController::class, 'resetRejectedNominasi']);
    Route::post('/api/admin/hapus-nominasi', [AdminDashboardController::class, 'hapusNominasi']);
    Route::get('/api/admin/results-status', [AdminDashboardController::class, 'getResultsStatus']);    
    Route::post('/api/admin/publish-results-all', [AdminDashboardController::class, 'publishResultsAll']);
    Route::post('/api/admin/publish-result-user', [AdminDashboardController::class, 'publishResultUser']);
    Route::post('/api/admin/unpublish-result-user', [AdminDashboardController::class, 'unpublishResultUser']);
    Route::post('/api/admin/buka-semua-kunci', [AdminDashboardController::class, 'bukaSemuaKunci']);
    Route::post('/api/admin/unpublish-results-all', [AdminDashboardController::class, 'unpublishResultsAll']);

    // ★ PIAGAM HASIL JUARA — kelola sertifikat per peserta/team
    Route::get('/api/admin/piagam-recipients', [AdminDashboardController::class, 'getPiagamRecipients']);
    Route::post('/api/admin/upload-piagam', [AdminDashboardController::class, 'uploadPiagam']);
    Route::post('/api/admin/delete-piagam', [AdminDashboardController::class, 'deletePiagam']);

    // ★ NOMINASI — kirim/cabut hasil nominasi ke semua peserta
    Route::post('/api/admin/toggle-nominasi-publish', [AdminDashboardController::class, 'toggleNominasiPublish']);
    Route::get('/api/admin/nominasi-publish-status', [AdminDashboardController::class, 'getNominasiPublishStatus']);

    // ★ KELOLA JURI — penugasan kategori & kelas per juri
    Route::get('/api/admin/juri-assignments', [AdminDashboardController::class, 'getJuriAssignments']);
    Route::post('/api/admin/juri-assignments', [AdminDashboardController::class, 'saveJuriAssignments']);
    Route::post('/api/admin/reset-juri-assignments', [AdminDashboardController::class, 'resetAllJuriAssignments']);
    Route::get('/api/admin/export-async', [AdminDashboardController::class, 'exportAsyncStart']);
    Route::get('/api/admin/export-status/{token}', [AdminDashboardController::class, 'exportAsyncStatus']);
    Route::get('/api/admin/export-download/{token}', [AdminDashboardController::class, 'exportAsyncDownload']);

    // WEBSITE MANAGEMENT ROUTES
    Route::get('/admin/website', [AdminWebsiteController::class, 'index'])->name('admin.website.index');
    Route::post('/admin/website/update', [AdminWebsiteController::class, 'update'])->name('admin.website.update');
    Route::post('/admin/website/upload-media', [AdminWebsiteController::class, 'uploadMedia'])->name('admin.website.upload-media');
});

/* ═══════════════════════════════════════════
   GLOBAL SETTING
   ═══════════════════════════════════════════ */
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/api/tank-range', [AdminDashboardController::class, 'getTankRange']);
    Route::post('/api/admin/tank-range', [AdminDashboardController::class, 'setTankRange']);
    Route::post('/api/admin/reset-tank', [AdminDashboardController::class, 'resetTankNumbers']);
});

/* ═══════════════════════════════════════════
   GOOGLE SHEETS SYNC
   ═══════════════════════════════════════════ */
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/api/sheets/test', [SheetsSyncController::class, 'testConnection']);
    Route::get('/api/sheets/sync-all', [SheetsSyncController::class, 'syncAll']);
    Route::get('/api/sheets/sync-peserta', [SheetsSyncController::class, 'syncPeserta']);
    Route::get('/api/sheets/sync-nominasi', [SheetsSyncController::class, 'syncNominasi']);
    Route::get('/api/sheets/sync-pil-nom', [SheetsSyncController::class, 'syncPilNom']);
    Route::get('/api/sheets/sync-ploting-tank', [SheetsSyncController::class, 'syncPlotingTank']);
    Route::get('/api/sheets/sync-nama-juri', [SheetsSyncController::class, 'syncNamaJuri']);
    Route::get('/api/sheets/sync-hasil-juri', [SheetsSyncController::class, 'syncHasilJuri']);
    Route::get('/api/sheets/sync-hasil-nominasi', [SheetsSyncController::class, 'syncHasilNominasi']);
    Route::get('/api/sheets/sync-nominasi-fix', [SheetsSyncController::class, 'syncNominasiFix']);
    Route::get('/api/sheets/sync-nilai-juri', [SheetsSyncController::class, 'syncNilaiJuri']);
    Route::get('/api/sheets/sync-cnt', [SheetsSyncController::class, 'syncCnt']);
    Route::get('/api/sheets/sync-mvp', [SheetsSyncController::class, 'syncMvp']);
});