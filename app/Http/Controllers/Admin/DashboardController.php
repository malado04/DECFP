<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\CcpWeight;
use App\Models\Centre;
use App\Models\ExamSession;
use App\Models\Score;
use App\Models\User;
use App\Services\ResultService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * 📊 Dashboard SUPER ADMIN
     */
    public function admin(Request $request)
    {
        $user = auth()->user();

        /** ---------------------------------------------------------
         *  🔎 1. Récupération session sélectionnée + liste sessions
         * --------------------------------------------------------*/
        $sessionId = $request->input('session_id');
        $selectedSession = $sessionId ? ExamSession::find($sessionId) : null;

        $allSessions = ExamSession::orderByDesc('start_date')->get();

        /** ---------------------------------------------------------
         *  🧮 2. Construction de la query candidats (filtrée si besoin)
         * --------------------------------------------------------*/
        $candidatesQuery = Candidate::query();

        if ($selectedSession) {
            $candidatesQuery->where('exam_session_id', $selectedSession->id);
        }

        /** ---------------------------------------------------------
         *  📊 3. Statistiques globales
         * --------------------------------------------------------*/
        $totalCandidates = $candidatesQuery->count();
        $totalSessions = ExamSession::count();
        $totalCentres = Centre::count();
        $totalJurys = User::role('jury')->count();

        /** ---------------------------------------------------------
         *  🏆 4. Top 5 centres (en fonction de la session filtrée)
         * --------------------------------------------------------*/
        $topCentres = Centre::withCount([
            'candidates' => function ($q) use ($selectedSession) {
                if ($selectedSession) {
                    $q->where('exam_session_id', $selectedSession->id);
                }
            },
        ])
            ->orderByDesc('candidates_count')
            ->take(5)
            ->get();

        /** ---------------------------------------------------------
         *  👥 5. 10 derniers candidats inscrits
         * --------------------------------------------------------*/
        $recentCandidates = $candidatesQuery
            ->with(['examSession', 'centre'])
            ->latest()
            ->take(10)
            ->get();

        /** ---------------------------------------------------------
         *  🧠 6. Analyse CCP (difficulté, moyenne, poids)
         * --------------------------------------------------------*/
        $ccpAnalysis = CcpWeight::with('competency')
            ->leftJoin('scores', 'scores.competency_id', '=', 'ccp_weights.competency_id')
            ->select(
                'ccp_weights.competency_id',
                'ccp_weights.weight'
            )
            ->selectRaw('AVG(scores.score) AS average_score')
            ->selectRaw("
            CASE
                WHEN AVG(scores.score) >= 15 THEN 'Faible'
                WHEN AVG(scores.score) >= 10 THEN 'Moyenne'
                ELSE 'Élevée'
            END AS difficulte
        ")
            ->groupBy('ccp_weights.competency_id', 'ccp_weights.weight')
            ->get();

        // Données pour graphique radar
        $ccpLabels = $ccpAnalysis->pluck('competency.title');
        $ccpAverages = $ccpAnalysis->pluck('average_score');
        $ccpWeights = $ccpAnalysis->pluck('weight');

        /** ---------------------------------------------------------
         *  📈 7. Données statistiques des sessions (graphique)
         * --------------------------------------------------------*/
        $sessionsData = ExamSession::withCount('candidates')->orderBy('created_at')->get();
        $sessionsLabels = $sessionsData->pluck('name');
        $sessionsCounts = $sessionsData->pluck('candidates_count');

        /** ---------------------------------------------------------
         *  📤 8. Envoi des données à la vue
         * --------------------------------------------------------*/
        return view('admin.dashboard.admin', compact(
            'totalCandidates', 'totalSessions', 'totalCentres', 'totalJurys',
            'topCentres', 'recentCandidates', 'allSessions', 'selectedSession',
            'sessionsLabels', 'sessionsCounts',
            'ccpAnalysis', 'ccpLabels', 'ccpAverages', 'ccpWeights'
        ));
    }

    /**
     * Tableau de bord Ministère (national).
     */
    public function ministere(Request $request)
    {
        return view('admin.dashboard.ministere', $this->overview($request, null));
    }

    /**
     * Tableau de bord régional : mêmes indicateurs, limités aux centres de la région.
     */
    public function region(Request $request)
    {
        return view('admin.dashboard.ministere', $this->overview($request, $request->user()->accessibleCentreIds()));
    }

    /**
     * Indicateurs agrégés, éventuellement limités à une liste de centres.
     */
    private function overview(Request $request, ?array $centreIds): array
    {
        $inScope = fn ($q, $column = 'centre_id') => $centreIds === null ? $q : $q->whereIn($column, $centreIds);

        $sessionsQuery = $inScope(ExamSession::query());
        $allSessions = (clone $sessionsQuery)->orderByDesc('start_date')->get();

        $selectedSession = $request->filled('session_id')
            ? $allSessions->firstWhere('id', (int) $request->input('session_id'))
            : null;

        $candidatesQuery = $inScope(Candidate::query());
        if ($selectedSession) {
            $candidatesQuery->where('exam_session_id', $selectedSession->id);
        }

        $topCentres = $inScope(Centre::query(), 'id')
            ->withCount(['candidates' => function ($q) use ($selectedSession) {
                if ($selectedSession) {
                    $q->where('exam_session_id', $selectedSession->id);
                }
            }])
            ->orderByDesc('candidates_count')
            ->take(5)
            ->get();

        $sessionsData = (clone $sessionsQuery)->withCount('candidates')->orderBy('created_at')->get();

        return [
            'totalCandidates' => (clone $candidatesQuery)->count(),
            'totalSessions' => $sessionsQuery->count(),
            'totalCentres' => $inScope(Centre::query(), 'id')->count(),
            'totalJurys' => $inScope(User::role('jury'))->count(),
            'topCentres' => $topCentres,
            'recentCandidates' => $candidatesQuery->with(['examSession', 'centre'])->latest()->take(10)->get(),
            'allSessions' => $allSessions,
            'selectedSession' => $selectedSession,
            'sessionsLabels' => $sessionsData->pluck('name'),
            'sessionsCounts' => $sessionsData->pluck('candidates_count'),
        ];
    }

    /**
     * Tableau de bord d'un centre.
     */
    public function centre(Request $request)
    {
        $centre = $request->user()->centre;

        if (! $centre) {
            return redirect()->route('profile.edit')->with('error', "Aucun centre n'est associé à votre compte. Contactez l'administrateur.");
        }

        $sessionsData = ExamSession::where('centre_id', $centre->id)
            ->withCount('candidates')
            ->orderBy('start_date')
            ->get();

        $pendingScores = Score::whereHas('examSession', fn ($q) => $q->where('centre_id', $centre->id))
            ->whereNull('validated_at')
            ->count();

        return view('admin.dashboard.centre', [
            'centre' => $centre,
            'totalCandidates' => Candidate::where('centre_id', $centre->id)->count(),
            'totalSessions' => $sessionsData->count(),
            'totalJurys' => User::role('jury')->where('centre_id', $centre->id)->count(),
            'pendingScores' => $pendingScores,
            'sessionsLabels' => $sessionsData->pluck('name'),
            'sessionsCounts' => $sessionsData->pluck('candidates_count'),
            'statusStats' => Candidate::where('centre_id', $centre->id)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
        ]);
    }

    /**
     * Tableau de bord du jury : candidats qui lui sont affectés.
     */
    public function jury(Request $request)
    {
        $jury = $request->user();

        $sessionsData = ExamSession::whereHas('candidates', fn ($q) => $q->where('jury_id', $jury->id))
            ->withCount(['candidates' => fn ($q) => $q->where('jury_id', $jury->id)])
            ->orderBy('created_at')
            ->get();

        $validatedScores = Score::where('validated_by', $jury->id)->count();

        return view('admin.dashboard.jury', [
            'totalCandidates' => Candidate::where('jury_id', $jury->id)->count(),
            'totalSessions' => $sessionsData->count(),
            'validatedScores' => $validatedScores,
            'sessionsLabels' => $sessionsData->pluck('name'),
            'sessionsCounts' => $sessionsData->pluck('candidates_count'),
        ]);
    }

    /**
     * Espace étudiant : ses inscriptions et résultats enregistrés.
     */
    public function student(Request $request)
    {
        $student = $request->user();

        $candidates = Candidate::with(['examSession.exam', 'results'])
            ->where('student_id', $student->id)
            ->get();

        $sessionsAverages = $candidates->map(fn ($c) => optional($c->results->firstWhere('exam_session_id', $c->exam_session_id))->total_score);

        return view('admin.dashboard.student', [
            'candidates' => $candidates,
            'student' => $student,
            'totalSessions' => $candidates->count(),
            'admis' => $candidates->filter(fn ($c) => $c->results->contains('decision', ResultService::ADMIS))->count(),
            'ajourne' => $candidates->filter(fn ($c) => $c->results->contains('decision', ResultService::AJOURNE))->count(),
            'sessionsLabels' => $candidates->pluck('examSession.name'),
            'sessionsAverages' => $sessionsAverages,
        ]);
    }
}
