<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\CandidateDocument;
use App\Models\ExamSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CandidateDocumentController extends Controller
{
    public function index(Request $request)
    {
        $documents = CandidateDocument::whereHas('candidate', fn ($q) => $q->accessibleBy($request->user()))
            ->with('candidate.centre')
            ->latest()
            ->paginate(50);

        return view('admin.candidate_documents.index', compact('documents'));
    }

    public function indexForSession(ExamSession $exam_session)
    {
        $this->authorizeCentre($exam_session->centre_id);

        $documents = CandidateDocument::whereHas('candidate', fn ($q) => $q->where('exam_session_id', $exam_session->id))
            ->with('candidate.centre')
            ->latest()
            ->paginate(50);

        return view('admin.candidate_documents.index', compact('documents'));
    }

    public function create(Request $request)
    {
        $candidates = Candidate::accessibleBy($request->user())->orderBy('last_name')->get();

        return view('admin.candidate_documents.create', compact('candidates'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'candidate_id' => 'required|exists:candidates,id',
            'type' => 'required|string|max:100',
            'file' => 'required|file|max:5120|mimes:'.SessionDocumentController::ALLOWED_MIMES,
        ]);

        $candidate = Candidate::findOrFail($data['candidate_id']);
        $this->authorizeCentre($candidate->centre_id);

        $file = $request->file('file');

        CandidateDocument::create([
            'candidate_id' => $candidate->id,
            'code' => 'DOC-'.strtoupper(Str::random(8)),
            'type' => $data['type'],
            'file_path' => $file->store('documents/candidates/'.$candidate->id, 'local'),
            'original_name' => $file->getClientOriginalName(),
        ]);

        return redirect()->route('admin.candidate_documents.index')->with('success', 'Document ajouté.');
    }

    public function show(CandidateDocument $candidate_document)
    {
        $this->authorizeCentre($candidate_document->candidate?->centre_id);

        return view('admin.candidate_documents.show', compact('candidate_document'));
    }

    public function download(CandidateDocument $candidate_document)
    {
        $this->authorizeCentre($candidate_document->candidate?->centre_id);

        abort_unless(Storage::disk('local')->exists($candidate_document->file_path), 404);

        return Storage::disk('local')->download(
            $candidate_document->file_path,
            $candidate_document->original_name ?? basename($candidate_document->file_path)
        );
    }

    public function destroy(CandidateDocument $candidate_document)
    {
        $this->authorizeCentre($candidate_document->candidate?->centre_id);

        Storage::disk('local')->delete($candidate_document->file_path);
        $candidate_document->delete();

        return redirect()->route('admin.candidate_documents.index')->with('success', 'Document supprimé.');
    }
}
