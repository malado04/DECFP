<?php

namespace App\Http\Requests;

use App\Models\Candidate;
use App\Models\ExamSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CandidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // le cloisonnement par centre est vérifié dans le contrôleur
    }

    protected function prepareForValidation(): void
    {
        // Pour les routes « par centre », le centre vient de l'URL.
        if ($centre = $this->route('centre')) {
            $this->merge(['centre_id' => is_object($centre) ? $centre->id : $centre]);
        }
    }

    public function rules(): array
    {
        $candidate = $this->route('candidate');

        return [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'sex' => 'nullable|in:M,F',
            'birthdate' => 'nullable|date|before:today',
            'birth_place' => 'nullable|string|max:255',
            'tel' => 'nullable|string|max:50',
            'adresse' => 'nullable|string|max:255',
            'national_id' => 'nullable|string|max:100',
            'ano_number' => 'nullable|string|max:100',
            'ano_number_2' => 'nullable|string|max:100',
            'n_base' => 'nullable|string|max:100',
            'provenance' => 'nullable|string|max:255',
            'registration_number' => ['nullable', 'string', 'max:100', Rule::unique('candidates')->ignore($candidate?->id)],
            'centre_id' => 'required|exists:centres,id',
            'exam_id' => 'required|exists:exams,id',
            'exam_session_id' => 'required|exists:exam_sessions,id',
            'student_id' => 'nullable|exists:users,id',
            'status' => ['nullable', Rule::in(Candidate::STATUSES)],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $session = ExamSession::find($this->input('exam_session_id'));
                if (! $session) {
                    return;
                }
                if ((int) $session->exam_id !== (int) $this->input('exam_id')) {
                    $validator->errors()->add('exam_session_id', "La session ne correspond pas à l'examen choisi.");
                }
                if ((int) $session->centre_id !== (int) $this->input('centre_id')) {
                    $validator->errors()->add('exam_session_id', "La session n'a pas lieu dans ce centre.");
                }
            },
        ];
    }
}
