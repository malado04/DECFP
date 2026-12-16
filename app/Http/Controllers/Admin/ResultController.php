<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamSession;
use App\Models\User;
use App\Services\ResultService;
use Barryvdh\DomPDF\Facade\Pdf;
use RuntimeException;

class ResultController extends Controller
{
    public function __construct(private ResultService $results) {}

    /**
     * PV à l'écran (tableau des notes, moyennes, décisions, statistiques).
     */
    public function index(int $session1, ?int $session2 = null)
    {
        return view('admin.results.index', $this->pvViewData($session1, $session2));
    }

    /**
     * PV imprimable.
     */
    public function pv(int $session1, ?int $session2 = null)
    {
        return view('admin.results.pv', $this->pvViewData($session1, $session2) + ['printable' => true]);
    }

    /**
     * PV au format PDF.
     */
    public function export(int $session1, ?int $session2 = null)
    {
        $data = $this->pvViewData($session1, $session2) + ['printable' => true, 'pdf' => true];

        $filename = 'PV_'.$data['exam']->code.'_'.$data['session1']->academic_year.'.pdf';

        return Pdf::loadView('admin.results.pv', $data)
            ->setPaper('a4', 'landscape')
            ->download(str_replace(['/', ' '], '-', $filename));
    }

    /**
     * Recalcul des résultats et enregistrement en base.
     */
    public function recalculate(int $session1, ?int $session2 = null)
    {
        [$s1, $s2] = $this->loadSessions($session1, $session2);

        try {
            $count = $this->results->recalculateAndSave($s1, $s2);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Résultats recalculés pour $count candidat(s).");
    }

    /**
     * @return array{0: ExamSession, 1: ?ExamSession}
     */
    private function loadSessions(int $session1, ?int $session2): array
    {
        $s1 = ExamSession::with(['exam', 'centre'])->findOrFail($session1);
        $s2 = $session2 ? ExamSession::with(['exam', 'centre'])->findOrFail($session2) : null;

        $this->authorizeCentre($s1->centre_id);
        if ($s2) {
            $this->authorizeCentre($s2->centre_id);
        }

        return [$s1, $s2];
    }

    private function pvViewData(int $session1, ?int $session2): array
    {
        [$s1, $s2] = $this->loadSessions($session1, $session2);

        try {
            $pvData = $this->results->buildPvData($s1, $s2);
        } catch (RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        $competencies = $this->results->competencies($s1);

        $secretaire = User::role('secretaire')->where('centre_id', $s1->centre_id)->first();

        return [
            'session1' => $s1,
            'session2' => $s2,
            'exam' => $s1->exam,
            'centre' => $s1->centre,
            'pvData' => $pvData,
            'stats' => $this->results->getStats($pvData),
            'firstTourCompetencies' => $competencies->where('round', 1)->values(),
            'secondTourCompetencies' => $competencies->where('round', '!=', 1)->values(),
            'passMark' => (float) ($s1->exam->min_score ?: config('decfp.default_pass_mark')),
            'secretaire' => $secretaire,
        ];
    }
}
