<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Centre;
use App\Models\Competency;
use App\Models\Exam;
use App\Models\ExamSession;
use Illuminate\Http\Request;

class ExamUController extends Controller
{
    /**
     * Afficher le formulaire d'édition d'un examen
     * Peut être utilisé en page complète ou en modal incluse dans show.blade
     */
    public function edit(Exam $exam)
    {
        $centres = Centre::all();
        $competencies = $exam->competencies()->get();

        return view('admin.exams.edit', compact('exam', 'centres', 'competencies'));
    }

    /**
     * Mettre à jour l'examen et ses compétences
     * Redirige toujours vers exam.show
     */
    public function update(Request $request, Exam $exam)
    {
        // Validation de l'examen
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:exams,code,'.$exam->id,
            'description' => 'nullable|string',
            'min_score' => 'nullable|numeric|min:0|max:20',
            'meta' => 'nullable|array',
        ]);

        $exam->update($data);

        // Mettre à jour les compétences si envoyées
        if ($request->has('competencies')) {
            foreach ($request->input('competencies') as $compId => $compData) {
                // Seules les compétences existantes de cet examen sont modifiées.
                Competency::where('id', $compId)
                    ->where('exam_id', $exam->id)
                    ->update([
                        'code' => $compData['code'] ?? null,
                        'title' => $compData['title'] ?? '',
                    ]);
            }
        }

        return redirect()->route('admin.exams.show', $exam)
            ->with('success', 'Examen et compétences mis à jour avec succès.');
    }

    /**
     * Afficher le détail d'un examen avec ses compétences
     */
    public function showM(ExamSession $exam_session)
    {
        $this->authorizeCentre($exam_session->centre_id);

        $exam_session->load(['centre', 'candidates', 'scores.candidate', 'documents']);
        $exam = $exam_session->exam;
        $session = $exam_session;
        $competencies = $exam_session->exam->competencies()->get(); // Récupère les compétences de l'examen lié

        return view('admin.exam_sessions.showM', compact('exam_session', 'exam', 'session', 'competencies'));
    }
}
