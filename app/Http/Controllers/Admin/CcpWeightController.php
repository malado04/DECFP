<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CcpWeight;
use App\Models\Exam;
use Illuminate\Http\Request;

class CcpWeightController extends Controller
{
    /**
     * Liste des examens avec la somme de leurs pondérations CCP.
     */
    public function index()
    {
        $exams = Exam::withCount('competencies')
            ->withSum('ccpWeights as weights_total', 'weight')
            ->orderBy('title')
            ->get();

        return view('admin.ccp_weights.index', compact('exams'));
    }

    public function edit(Exam $exam)
    {
        $competencies = $exam->competencies()->orderBy('order')->get();
        $weights = $exam->ccpWeights->pluck('weight', 'competency_id');

        return view('admin.ccp_weights.edit', compact('exam', 'competencies', 'weights'));
    }

    public function update(Request $request, Exam $exam)
    {
        $request->validate([
            'weights.*' => 'required|numeric|min:0|max:100',
        ]);

        $weights = array_intersect_key($request->input('weights', []), $exam->competencies()->pluck('id')->flip()->all());

        if (abs(array_sum($weights) - 100) > 0.01) {
            return back()->with('error', 'La somme des pondérations doit être exactement 100% !');
        }

        foreach ($weights as $competencyId => $weight) {
            CcpWeight::updateOrCreate(
                [
                    'exam_id' => $exam->id,
                    'competency_id' => $competencyId,
                ],
                [
                    'weight' => $weight,
                ]
            );
        }

        return back()->with('success', 'Pondérations mises à jour avec succès !');
    }
}
