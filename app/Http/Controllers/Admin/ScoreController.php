<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\Competency;
use App\Models\ExamSession;
use App\Models\Score;
use App\Services\ResultService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ScoreController extends Controller
{
    /**
     * Choix de la session dont on saisit les notes.
     */
    public function index(Request $request)
    {
        $sessions = ExamSession::accessibleBy($request->user())
            ->with(['exam', 'centre'])
            ->withCount('candidates')
            ->orderByDesc('start_date')
            ->paginate(25);

        return view('admin.scores.sessions', compact('sessions'));
    }

    /**
     * Feuille de notes d'une session.
     */
    public function indexForSession(ExamSession $exam_session, ResultService $results)
    {
        $this->authorizeCentre($exam_session->centre_id);

        $candidates = Candidate::where('exam_session_id', $exam_session->id)
            ->with('centre')
            ->orderBy('last_name')
            ->get();

        $competencies = Competency::where('exam_id', $exam_session->exam_id)->orderBy('round')->orderBy('order')->get();

        $scores = Score::where('exam_session_id', $exam_session->id)
            ->get()
            ->groupBy(fn ($s) => $s->candidate_id.'-'.$s->competency_id);

        $results = collect($results->buildPvData($exam_session))->keyBy(fn ($row) => $row['candidate']->id);

        return view('admin.scores.index', compact('exam_session', 'candidates', 'competencies', 'scores', 'results'));
    }

    public function edit(Score $score)
    {
        $this->authorizeCentre($score->examSession?->centre_id);

        return view('admin.scores.edit', compact('score'));
    }

    public function update(Request $request, Score $score)
    {
        $this->authorizeCentre($score->examSession?->centre_id);

        $data = $request->validate($this->scoreRules());

        if ($score->validated_at) {
            return back()->with('warning', 'Score déjà validé, modification impossible.');
        }

        $score->fill([
            'score' => $data['status'] === 'absent' ? null : $data['score'],
            'status' => $data['status'],
            'entered_by' => Auth::id(),
        ]);

        if ($request->boolean('validate') && $request->user()->hasAnyRole(['super-admin', 'jury'])) {
            $this->assertComplete($score);
            $score->validated_at = now();
            $score->validated_by = Auth::id();
        }

        $score->save();

        return back()->with('success', 'Score mis à jour.');
    }

    /**
     * Enregistrement en masse de la feuille de notes (les notes validées ne sont pas modifiées).
     */
    public function store(Request $request)
    {
        $request->validate([
            'exam_session_id' => 'required|exists:exam_sessions,id',
            'scores' => 'required|array',
            'scores.*.*.score' => 'nullable|numeric|min:0|max:'.config('decfp.max_score'),
            'scores.*.*.status' => ['nullable', Rule::in(Score::STATUSES)],
        ]);

        $session = ExamSession::findOrFail($request->exam_session_id);
        $this->authorizeCentre($session->centre_id);

        $candidateIds = Candidate::where('exam_session_id', $session->id)->pluck('id')->flip();
        $competencyIds = Competency::where('exam_id', $session->exam_id)->pluck('id')->flip();

        $saved = 0;

        DB::transaction(function () use ($request, $session, $candidateIds, $competencyIds, &$saved) {
            foreach ($request->input('scores') as $candidateId => $compScores) {
                if (! $candidateIds->has($candidateId)) {
                    continue; // candidat d'une autre session : ignoré
                }

                foreach ($compScores as $competencyId => $data) {
                    if (! $competencyIds->has($competencyId)) {
                        continue;
                    }

                    $status = $data['status'] ?? 'present';
                    $value = $data['score'] ?? null;

                    $score = Score::firstOrNew([
                        'exam_session_id' => $session->id,
                        'candidate_id' => $candidateId,
                        'competency_id' => $competencyId,
                    ]);

                    if ($score->validated_at) {
                        continue;
                    }
                    if (! $score->exists && $value === null && $status !== 'absent') {
                        continue; // rien saisi
                    }

                    $score->fill([
                        'score' => $status === 'absent' ? null : $value,
                        'status' => $status,
                        'entered_by' => Auth::id(),
                    ])->save();
                    $saved++;
                }
            }
        });

        return back()->with('success', "$saved note(s) enregistrée(s).");
    }

    /**
     * Validation (verrouillage) d'une note par le jury.
     */
    public function validateScore(Request $request)
    {
        $data = $request->validate([
            'exam_session_id' => 'required|exists:exam_sessions,id',
            'candidate_id' => 'required|exists:candidates,id',
            'competency_id' => 'required|exists:competencies,id',
        ] + $this->scoreRules());

        $session = ExamSession::findOrFail($data['exam_session_id']);
        $this->authorizeCentre($session->centre_id);
        $this->assertBelongsToSession($session, $data['candidate_id'], $data['competency_id']);

        $score = Score::firstOrNew([
            'exam_session_id' => $session->id,
            'candidate_id' => $data['candidate_id'],
            'competency_id' => $data['competency_id'],
        ]);

        if ($score->validated_at) {
            return response()->json(['message' => 'Note déjà validée.'], 422);
        }

        $score->fill([
            'score' => $data['status'] === 'absent' ? null : $data['score'],
            'status' => $data['status'],
            'entered_by' => $score->entered_by ?? Auth::id(),
        ]);
        $this->assertComplete($score);

        $score->validated_by = Auth::id();
        $score->validated_at = now();
        $score->save();

        return response()->json([
            'success' => true,
            'validatedBy' => $request->user()->name,
            'message' => 'Score validé.',
        ]);
    }

    /**
     * Déverrouillage d'une note validée (permission unlock-scores).
     */
    public function unlockScore(Request $request)
    {
        $data = $request->validate([
            'exam_session_id' => 'required|exists:exam_sessions,id',
            'candidate_id' => 'required|exists:candidates,id',
            'competency_id' => 'required|exists:competencies,id',
        ]);

        $score = Score::where($data)->firstOrFail();
        $this->authorizeCentre($score->examSession?->centre_id);

        $score->update(['validated_by' => null, 'validated_at' => null]);

        return response()->json(['success' => true]);
    }

    private function scoreRules(): array
    {
        return [
            'score' => 'nullable|required_unless:status,absent|numeric|min:0|max:'.config('decfp.max_score'),
            'status' => ['required', Rule::in(Score::STATUSES)],
        ];
    }

    private function assertComplete(Score $score): void
    {
        if ($score->status !== 'absent' && $score->score === null) {
            throw ValidationException::withMessages(['score' => 'Saisissez la note avant de la valider.']);
        }
    }

    private function assertBelongsToSession(ExamSession $session, $candidateId, $competencyId): void
    {
        $ok = Candidate::whereKey($candidateId)->where('exam_session_id', $session->id)->exists()
            && Competency::whereKey($competencyId)->where('exam_id', $session->exam_id)->exists();

        if (! $ok) {
            throw ValidationException::withMessages(['candidate_id' => "Le candidat ou la compétence n'appartient pas à cette session."]);
        }
    }
}
