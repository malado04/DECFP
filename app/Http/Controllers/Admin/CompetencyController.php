<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Competency;
use App\Models\Exam;
use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompetencyController extends Controller
{
    public function index()
    {
        $competencies = Competency::with(['exam', 'group'])->orderBy('exam_id')->orderBy('round')->orderBy('order')->get();

        return view('admin.competencies.index', compact('competencies'));
    }

    public function create()
    {
        return view('admin.competencies.create', $this->formData());
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['coefficient'] = $data['coefficient'] ?? 1;
        $data['order'] = $data['order'] ?? 1;
        $data['round'] = $data['round'] ?? 1;

        $competency = Competency::create($data);

        if (empty($competency->code)) {
            $competency->update(['code' => 'COMP-'.str_pad($competency->id, 3, '0', STR_PAD_LEFT)]);
        }

        return redirect()->route('admin.competencies.index')->with('success', 'Compétence créée avec succès.');
    }

    public function show(Competency $competency)
    {
        return view('admin.competencies.show', compact('competency'));
    }

    public function edit(Competency $competency)
    {
        return view('admin.competencies.edit', $this->formData() + ['competency' => $competency]);
    }

    public function update(Request $request, Competency $competency)
    {
        $data = $request->validate($this->rules($competency));
        $data['coefficient'] = $data['coefficient'] ?? 1;
        $data['order'] = $data['order'] ?? 1;

        $competency->update($data);

        return redirect()->route('admin.competencies.index')->with('success', 'Compétence mise à jour avec succès.');
    }

    public function destroy(Competency $competency)
    {
        if ($competency->scores()->exists()) {
            return back()->with('error', 'Des notes existent pour cette compétence : suppression impossible.');
        }

        $competency->delete();

        return redirect()->route('admin.competencies.index')->with('success', 'Compétence supprimée avec succès.');
    }

    private function rules(?Competency $competency = null): array
    {
        return [
            'exam_id' => 'required|exists:exams,id',
            'group_id' => ['nullable', Rule::exists('groups', 'id')->where('exam_id', request('exam_id'))],
            'code' => ['nullable', 'string', 'max:50', Rule::unique('competencies')->where('exam_id', request('exam_id'))->ignore($competency?->id)],
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'max_score' => 'required|numeric|min:0|max:'.config('decfp.max_score'),
            'coefficient' => 'nullable|integer|min:1|max:100',
            'order' => 'nullable|integer|min:0',
            'round' => 'nullable|integer|in:1,2',
        ];
    }

    private function formData(): array
    {
        return [
            'exams' => Exam::orderBy('title')->get(),
            'groups' => Group::with('exam')->orderBy('exam_id')->orderBy('order')->get(),
        ];
    }
}
