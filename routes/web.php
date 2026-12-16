<?php

use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\CandidateController;
use App\Http\Controllers\Admin\CandidateDocumentController;
use App\Http\Controllers\Admin\CcpWeightController;
use App\Http\Controllers\Admin\CenterController;
use App\Http\Controllers\Admin\CompetencyController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExamController;
use App\Http\Controllers\Admin\ExamSessionController;
use App\Http\Controllers\Admin\ExamUController;
use App\Http\Controllers\Admin\ExamWeightController;
use App\Http\Controllers\Admin\GroupController;
use App\Http\Controllers\Admin\PvController;
use App\Http\Controllers\Admin\ResultController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\ScoreController;
use App\Http\Controllers\Admin\SessionDocumentController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Groupes de rôles
|--------------------------------------------------------------------------
| Chaque groupe de routes est protégé côté serveur par le middleware
| `role` de Spatie. Le cloisonnement par centre est vérifié en plus dans
| les contrôleurs (Gate `access-centre`).
*/
$national = 'role:super-admin|ministere';
$supervision = 'role:super-admin|ministere|regional-admin';
$examConfig = 'role:super-admin|ministere|centre-admin';
$centreStaff = 'role:super-admin|ministere|regional-admin|centre-admin|secretaire';
$scoring = 'role:super-admin|centre-admin|jury';
$resultsReaders = 'role:super-admin|ministere|regional-admin|centre-admin|jury|lecteur';

Route::get('/', function () {
    return view('welcome');
});

require __DIR__.'/auth.php';

Route::middleware('auth')->group(function () {
    // Redirige vers le tableau de bord adapté au rôle
    Route::get('dashboard', fn () => redirect()->route(auth()->user()->dashboardRoute()))->name('dashboard');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('admin')->middleware('auth')->name('admin.')->group(function () use (
    $national, $supervision, $examConfig, $centreStaff, $scoring, $resultsReaders
) {
    /*
    | Tableaux de bord par rôle
    */
    Route::get('dashboard/admin', [DashboardController::class, 'admin'])->middleware('role:super-admin')->name('dashboard.admin');
    Route::get('dashboard/ministere', [DashboardController::class, 'ministere'])->middleware($national)->name('dashboard.ministere');
    Route::get('dashboard/region', [DashboardController::class, 'region'])->middleware($supervision)->name('dashboard.region');
    Route::get('dashboard/centre', [DashboardController::class, 'centre'])->middleware('role:super-admin|centre-admin|secretaire')->name('dashboard.centre');
    Route::get('dashboard/jury', [DashboardController::class, 'jury'])->middleware('role:super-admin|jury|lecteur')->name('dashboard.jury');
    Route::get('dashboard/student', [DashboardController::class, 'student'])->name('dashboard.student');

    /*
    | Centres
    */
    Route::middleware($centreStaff)->group(function () {
        Route::get('centres', [CenterController::class, 'index'])->name('centres.index');
        Route::get('centres/{centre}', [CenterController::class, 'show'])->whereNumber('centre')->name('centres.show');
        Route::get('centres/{centre}/sessions', [ExamSessionController::class, 'byCentre'])->name('centres.sessions');
    });
    Route::middleware($national)->group(function () {
        Route::get('centres/create', [CenterController::class, 'create'])->name('centres.create');
        Route::post('centres', [CenterController::class, 'store'])->name('centres.store');
        Route::get('centres/{centre}/edit', [CenterController::class, 'edit'])->name('centres.edit');
        Route::put('centres/{centre}', [CenterController::class, 'update'])->name('centres.update');
        Route::delete('centres/{centre}', [CenterController::class, 'destroy'])->name('centres.destroy');
    });

    /*
    | Examens, compétences, groupes, pondérations
    */
    Route::middleware($examConfig)->group(function () {
        Route::resource('exams', ExamController::class);
        Route::get('exams/{exam}/editU', [ExamUController::class, 'edit'])->name('examsU.edit');
        Route::put('exams/{exam}/updateU', [ExamUController::class, 'update'])->name('examsU.update');

        Route::get('exams/{exam}/ccp-weights', [CcpWeightController::class, 'edit'])->name('ccp.weights.edit');
        Route::post('exams/{exam}/ccp-weights', [CcpWeightController::class, 'update'])->name('ccp.weights.update');
        Route::get('ccp_weights', [CcpWeightController::class, 'index'])->name('ccp_weights.index');
        Route::patch('exams/{exam}/competencies/{competency}/weight', [ExamWeightController::class, 'update'])->name('weights.update');
        Route::patch('exams/{exam}/weights', [ExamWeightController::class, 'updateAll'])->name('weights.updateAll');

        Route::resource('competencies', CompetencyController::class);
        Route::resource('groups', GroupController::class)->except(['show']);
    });

    /*
    | Sessions d'examen et documents de session
    */
    Route::middleware($examConfig)->group(function () {
        Route::get('exam_sessions/create', [ExamSessionController::class, 'create'])->name('exam_sessions.create');
        Route::post('exam_sessions', [ExamSessionController::class, 'store'])->name('exam_sessions.store');
        Route::get('exam_sessions/{exam_session}/edit', [ExamSessionController::class, 'edit'])->name('exam_sessions.edit');
        Route::put('exam_sessions/{exam_session}', [ExamSessionController::class, 'update'])->name('exam_sessions.update');
        Route::delete('exam_sessions/{exam_session}', [ExamSessionController::class, 'destroy'])->name('exam_sessions.destroy');
        Route::post('exam_sessions/{examSession}/documents', [SessionDocumentController::class, 'store'])->name('exam_sessions.documents.store');
        Route::delete('documents/{document}', [SessionDocumentController::class, 'destroy'])->name('documents.destroy');
    });
    Route::middleware($resultsReaders)->group(function () {
        Route::get('exam_sessions', [ExamSessionController::class, 'index'])->name('exam_sessions.index');
        Route::get('exam_sessions/{exam_session}', [ExamSessionController::class, 'show'])->name('exam_sessions.show');
        Route::get('exam_sessions/{exam_session}/showM', [ExamUController::class, 'showM'])->name('exam_sessions.showM');
        Route::get('documents/{document}/download', [SessionDocumentController::class, 'download'])->name('documents.download');
    });

    /*
    | Candidats et documents candidats
    */
    Route::middleware($centreStaff)->group(function () {
        Route::prefix('candidates')->name('candidates.')->group(function () {
            Route::get('/', [CandidateController::class, 'index'])->name('index');
            Route::get('/create', [CandidateController::class, 'create'])->name('create');
            Route::post('/', [CandidateController::class, 'store'])->name('store');
            Route::get('/{candidate}', [CandidateController::class, 'show'])->name('show');
            Route::get('/{candidate}/edit', [CandidateController::class, 'edit'])->name('edit');
            Route::put('/{candidate}', [CandidateController::class, 'update'])->name('update');
            Route::delete('/{candidate}', [CandidateController::class, 'destroy'])->name('destroy');
            Route::post('/{candidate}/status', [CandidateController::class, 'updateStatus'])->name('updateStatus');
        });

        Route::prefix('centres/{centre}/candidates')->name('centres.candidates.')->group(function () {
            Route::get('/', [CandidateController::class, 'indexForCentre'])->name('index');
            Route::get('/create', [CandidateController::class, 'createForCentre'])->name('create');
            Route::post('/', [CandidateController::class, 'storeForCentre'])->name('store');
            Route::get('/import', [CandidateController::class, 'importForm'])->name('import.form');
            Route::post('/import', [CandidateController::class, 'import'])->name('import');
            Route::get('/export', [CandidateController::class, 'export'])->name('export');
        });

        Route::get('exam_sessions/{exam_session}/candidates', [CandidateController::class, 'indexForSession'])->name('sessions.candidates');
        Route::get('exam_sessions/{exam_session}/documents', [CandidateDocumentController::class, 'indexForSession'])->name('sessions.documents');

        Route::resource('candidate_documents', CandidateDocumentController::class)->except(['edit', 'update']);
        Route::get('candidate_documents/{candidate_document}/download', [CandidateDocumentController::class, 'download'])->name('candidate_documents.download');
    });

    /*
    | Notes
    */
    Route::middleware($scoring)->group(function () {
        Route::get('scores', [ScoreController::class, 'index'])->name('scores.index');
        Route::post('scores', [ScoreController::class, 'store'])->name('scores.store');
        Route::get('scores/{score}/edit', [ScoreController::class, 'edit'])->name('scores.edit');
        Route::put('scores/{score}', [ScoreController::class, 'update'])->name('scores.update');
        Route::get('exam_sessions/{exam_session}/scores', [ScoreController::class, 'indexForSession'])->name('sessions.scores');
    });
    Route::post('scores/validate', [ScoreController::class, 'validateScore'])->middleware('role:super-admin|jury')->name('scores.validate');
    Route::post('scores/unlock', [ScoreController::class, 'unlockScore'])->middleware('can:unlock-scores')->name('scores.unlock');

    /*
    | Résultats et procès-verbaux
    */
    Route::middleware($resultsReaders)->group(function () {
        Route::get('results', [PvController::class, 'index'])->name('results.sessions');
        Route::get('results/{session1}/pv/{session2?}', [ResultController::class, 'pv'])->whereNumber(['session1', 'session2'])->name('results.pv');
        Route::get('results/{session1}/pdf/{session2?}', [ResultController::class, 'export'])->whereNumber(['session1', 'session2'])->name('results.export');
        Route::get('results/{session1}/{session2?}', [ResultController::class, 'index'])->whereNumber(['session1', 'session2'])->name('results.index');
        Route::get('pv', [PvController::class, 'index'])->name('pv.index');
    });
    Route::post('results/recalculate/{session1}/{session2?}', [ResultController::class, 'recalculate'])
        ->middleware('role:super-admin|ministere|centre-admin|jury')
        ->whereNumber(['session1', 'session2'])
        ->name('results.recalculate');

    /*
    | Audit
    */
    Route::resource('audit', AuditController::class)->only(['index', 'show'])->middleware($national);

    /*
    | Utilisateurs et rôles (super-admin uniquement)
    */
    Route::middleware('role:super-admin')->group(function () {
        Route::resource('users', UserController::class);
        Route::resource('roles', RoleController::class)->only(['index', 'show']);
    });
});
