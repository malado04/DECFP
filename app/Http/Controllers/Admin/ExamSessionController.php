<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Centre;
use App\Models\Exam;
use App\Models\ExamSession;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExamSessionController extends Controller
{
    public function index(Request $request)
    {
        $sessions = ExamSession::accessibleBy($request->user())
            ->with(['exam', 'centre'])
            ->orderByDesc('start_date')
            ->get();

        return view('admin.exam_sessions.index', compact('sessions'));
    }

    public function byCentre(Centre $centre)
    {
        $this->authorizeCentre($centre->id);

        $sessions = ExamSession::with('exam')
            ->where('centre_id', $centre->id)
            ->orderBy('exam_id')
            ->orderBy('start_date')
            ->get()
            ->groupBy(fn ($s) => $s->exam->title ?? '—');

        return view('admin.exam_sessions.by_centre', compact('centre', 'sessions'));
    }

    public function create(Request $request)
    {
        $centres = Centre::accessibleBy($request->user())->orderBy('name')->get();
        $exams = Exam::orderBy('title')->get();

        return view('admin.exam_sessions.create', compact('centres', 'exams'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $this->authorizeCentre($data['centre_id']);

        ExamSession::create($data);

        return redirect()->route('admin.exam_sessions.index')->with('success', 'Session créée');
    }

    public function show(ExamSession $exam_session)
    {
        $this->authorizeCentre($exam_session->centre_id);

        $exam_session->load([
            'centre',
            'candidates',
            'scores.candidate',
            'documents',
            'exam.competencies',
        ]);

        return view('admin.exam_sessions.show', compact('exam_session'));
    }

    public function edit(Request $request, ExamSession $exam_session)
    {
        $this->authorizeCentre($exam_session->centre_id);

        $session = $exam_session;
        $centres = Centre::accessibleBy($request->user())->orderBy('name')->get();
        $exams = Exam::orderBy('title')->get();

        return view('admin.exam_sessions.edit', compact('session', 'centres', 'exams'));
    }

    public function update(Request $request, ExamSession $exam_session)
    {
        $this->authorizeCentre($exam_session->centre_id);

        $data = $request->validate($this->rules($exam_session));
        $this->authorizeCentre($data['centre_id']);

        $exam_session->update($data);

        return redirect()->route('admin.exam_sessions.index')->with('success', 'Session mise à jour');
    }

    /**
     * Suppression logique, refusée si des notes ont déjà été saisies.
     */
    public function destroy(ExamSession $exam_session)
    {
        $this->authorizeCentre($exam_session->centre_id);

        if ($exam_session->scores()->exists()) {
            return back()->with('error', 'Cette session contient des notes : suppression impossible.');
        }

        $exam_session->delete();

        return redirect()->route('admin.exam_sessions.index')->with('success', 'Session supprimée');
    }

    private function rules(?ExamSession $session = null): array
    {
        return [
            'name' => 'required|string|max:255',
            'academic_year' => ['required', 'string', 'regex:/^\d{4}-\d{4}$/'],
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'centre_id' => 'required|exists:centres,id',
            'exam_id' => 'required|exists:exams,id',
            'type' => ['required', Rule::in(['normale', 'rattrapage', 'speciale'])],
            'settings' => 'nullable|array',
        ];
    }
}
