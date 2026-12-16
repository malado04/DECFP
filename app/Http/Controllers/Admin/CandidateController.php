<?php

namespace App\Http\Controllers\Admin;

use App\Exports\CandidatesExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\CandidateRequest;
use App\Imports\CandidatesImport;
use App\Models\Candidate;
use App\Models\Centre;
use App\Models\Exam;
use App\Models\ExamSession;
use App\Services\CodeGenerator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException as ExcelValidationException;

class CandidateController extends Controller
{
    public function __construct(private CodeGenerator $codes) {}

    /**
     * Liste des candidats des centres accessibles.
     */
    public function index(Request $request)
    {
        $candidates = Candidate::accessibleBy($request->user())
            ->with(['exam', 'examSession', 'centre'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->input('q').'%';
                $q->where(fn ($w) => $w->where('last_name', 'like', $term)
                    ->orWhere('first_name', 'like', $term)
                    ->orWhere('registration_number', 'like', $term));
            })
            ->orderBy('last_name')
            ->paginate(50)
            ->withQueryString();

        return view('admin.candidates.index', compact('candidates'));
    }

    public function indexForCentre(Centre $centre)
    {
        $this->authorizeCentre($centre->id);

        $candidates = $centre->candidates()->with(['exam', 'examSession', 'centre'])->orderBy('last_name')->paginate(50);

        return view('admin.candidates.index', compact('candidates', 'centre'));
    }

    public function indexForSession(ExamSession $exam_session)
    {
        $this->authorizeCentre($exam_session->centre_id);

        $candidates = $exam_session->candidates()->with(['exam', 'examSession', 'centre'])->orderBy('last_name')->paginate(50);

        return view('admin.candidates.index', compact('candidates'));
    }

    public function show(Candidate $candidate)
    {
        $this->authorizeCentre($candidate->centre_id);

        $candidate->load(['exam', 'examSession', 'centre', 'documents', 'results', 'scores.competency']);

        return view('admin.candidates.show', compact('candidate'));
    }

    public function create()
    {
        return view('admin.candidates.create', $this->formData());
    }

    public function createForCentre(Centre $centre)
    {
        $this->authorizeCentre($centre->id);

        return view('admin.candidates.create', $this->formData() + ['centre' => $centre]);
    }

    public function store(CandidateRequest $request)
    {
        $candidate = $this->createCandidate($request->validated());

        return redirect()->route('admin.candidates.index')
            ->with('success', "Candidat ajouté (n° {$candidate->registration_number}).");
    }

    public function storeForCentre(CandidateRequest $request, Centre $centre)
    {
        $this->createCandidate($request->validated());

        return redirect()->route('admin.centres.candidates.index', $centre)
            ->with('success', 'Candidat ajouté avec succès.');
    }

    public function edit(Candidate $candidate)
    {
        $this->authorizeCentre($candidate->centre_id);

        return view('admin.candidates.edit', $this->formData() + ['candidate' => $candidate]);
    }

    public function update(CandidateRequest $request, Candidate $candidate)
    {
        $this->authorizeCentre($candidate->centre_id);
        $data = $request->validated();
        $this->authorizeCentre($data['centre_id']);

        // Le numéro d'inscription est conservé : il figure sur les documents déjà émis.
        $data['registration_number'] = $data['registration_number'] ?? $candidate->registration_number;
        $data['status'] = $data['status'] ?? $candidate->status;

        $candidate->update($data);

        return redirect()->route('admin.candidates.index')
            ->with('success', 'Candidat mis à jour avec succès.');
    }

    /**
     * Suppression logique : le candidat reste en base pour l'historique et l'audit.
     */
    public function destroy(Candidate $candidate)
    {
        $this->authorizeCentre($candidate->centre_id);

        if ($candidate->scores()->whereNotNull('validated_at')->exists()) {
            return back()->with('error', 'Ce candidat a des notes validées : suppression impossible.');
        }

        $candidate->delete();

        return back()->with('success', 'Candidat supprimé.');
    }

    public function updateStatus(Request $request, Candidate $candidate)
    {
        $this->authorizeCentre($candidate->centre_id);

        $request->validate([
            'status' => ['required', Rule::in(Candidate::STATUSES)],
        ]);

        $candidate->update(['status' => $request->status]);

        return response()->json(['success' => true]);
    }

    public function importForm(Centre $centre)
    {
        $this->authorizeCentre($centre->id);

        $sessions = $centre->examSessions()->with('exam')->orderByDesc('start_date')->get();

        return view('admin.centres.import', compact('centre', 'sessions'));
    }

    public function import(Request $request, Centre $centre)
    {
        $this->authorizeCentre($centre->id);

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
            'exam_session_id' => ['required', Rule::exists('exam_sessions', 'id')->where('centre_id', $centre->id)],
        ]);

        $session = ExamSession::findOrFail($request->exam_session_id);

        try {
            $import = new CandidatesImport($session, $this->codes);
            Excel::import($import, $request->file('file'));
        } catch (ExcelValidationException $e) {
            $messages = collect($e->failures())
                ->map(fn ($f) => 'Ligne '.$f->row().' : '.implode(', ', $f->errors()))
                ->take(10)
                ->all();

            return back()->withErrors($messages);
        }

        return redirect()->route('admin.centres.candidates.index', $centre)
            ->with('success', "{$import->count} candidat(s) importé(s).");
    }

    public function export(Centre $centre)
    {
        $this->authorizeCentre($centre->id);

        return Excel::download(new CandidatesExport($centre->id), 'candidats_'.$centre->code.'.xlsx');
    }

    /**
     * Crée un candidat avec un numéro d'inscription unique et séquentiel par session.
     */
    private function createCandidate(array $data): Candidate
    {
        $this->authorizeCentre($data['centre_id']);
        $data['status'] = $data['status'] ?? 'inscrit';

        if (! empty($data['registration_number'])) {
            return Candidate::create($data);
        }

        return $this->codes->createWithCode(
            Candidate::class,
            'registration_number',
            self::registrationPrefix(ExamSession::with(['centre', 'exam'])->findOrFail($data['exam_session_id'])),
            $data
        );
    }

    public static function registrationPrefix(ExamSession $session): string
    {
        return strtoupper(($session->centre->code ?? $session->centre_id).'-'.($session->exam->code ?? $session->exam_id).'-S'.$session->id.'-');
    }

    private function formData(): array
    {
        $user = auth()->user();

        return [
            'exams' => Exam::orderBy('title')->get(),
            'sessions' => ExamSession::accessibleBy($user)->with('exam')->orderByDesc('start_date')->get(),
            'centres' => Centre::accessibleBy($user)->orderBy('name')->get(),
        ];
    }
}
