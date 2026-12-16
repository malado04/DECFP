<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateWeightRequest;
use App\Models\Competency;
use App\Models\Exam;
use App\Services\ExamWeightService;
use Illuminate\Http\Request;

class ExamWeightController extends Controller
{
    public function update(UpdateWeightRequest $request, Exam $exam, Competency $competency)
    {
        app(ExamWeightService::class)->setWeight(
            $exam,
            $competency,
            $request->weight
        );

        return back()->with('success', 'Poids mis à jour avec succès.');
    }

    public function updateAll(Request $request, Exam $exam)
    {
        $weights = $request->input('weights', []);

        foreach ($weights as $competencyId => $weight) {
            app(ExamWeightService::class)->setWeight(
                $exam,
                Competency::find($competencyId),
                floatval($weight)
            );
        }

        return back()->with('success', 'Pondérations mises à jour avec succès.');
    }
}
