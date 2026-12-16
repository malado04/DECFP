<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamSession;
use App\Models\SessionDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SessionDocumentController extends Controller
{
    /** Types de fichiers acceptés pour les documents officiels. */
    public const ALLOWED_MIMES = 'pdf,jpg,jpeg,png,doc,docx,xls,xlsx';

    public function store(Request $request, ExamSession $examSession)
    {
        $this->authorizeCentre($examSession->centre_id);

        $request->validate([
            'title' => 'required|string|max:255',
            'file' => 'required|file|max:5120|mimes:'.self::ALLOWED_MIMES,
        ]);

        $file = $request->file('file');

        // Disque privé : le fichier n'est accessible que via download(), après contrôle des droits.
        $path = $file->store('documents/sessions/'.$examSession->id, 'local');

        SessionDocument::create([
            'exam_session_id' => $examSession->id,
            'title' => $request->title,
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
        ]);

        return back()->with('success', 'Document ajouté avec succès.');
    }

    public function download(SessionDocument $document)
    {
        $this->authorizeCentre($document->session?->centre_id);

        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_name ?? basename($document->file_path));
    }

    public function destroy(SessionDocument $document)
    {
        $this->authorizeCentre($document->session?->centre_id);

        Storage::disk('local')->delete($document->file_path);
        $document->delete();

        return back()->with('success', 'Document supprimé.');
    }
}
