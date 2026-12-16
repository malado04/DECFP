<?php

namespace App\Imports;

use App\Http\Controllers\Admin\CandidateController;
use App\Models\Candidate;
use App\Models\ExamSession;
use App\Services\CodeGenerator;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Import de candidats dans une session (colonnes : first_name, last_name, sex,
 * birthdate, birth_place, national_id, tel, registration_number facultatif).
 */
class CandidatesImport implements ToCollection, WithHeadingRow, WithValidation
{
    public int $count = 0;

    public function __construct(private ExamSession $session, private CodeGenerator $codes) {}

    public function collection(Collection $rows): void
    {
        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $data = [
                    'first_name' => trim((string) $row['first_name']),
                    'last_name' => trim((string) $row['last_name']),
                    'sex' => isset($row['sex']) ? strtoupper(substr((string) $row['sex'], 0, 1)) : null,
                    'birthdate' => $this->parseDate($row['birthdate'] ?? null),
                    'birth_place' => $row['birth_place'] ?? null,
                    'national_id' => isset($row['national_id']) ? (string) $row['national_id'] : null,
                    'tel' => isset($row['tel']) ? (string) $row['tel'] : null,
                    'status' => 'inscrit',
                    'centre_id' => $this->session->centre_id,
                    'exam_id' => $this->session->exam_id,
                    'exam_session_id' => $this->session->id,
                ];

                if (! empty($row['registration_number'])) {
                    Candidate::create($data + ['registration_number' => (string) $row['registration_number']]);
                } else {
                    $this->codes->createWithCode(Candidate::class, 'registration_number', CandidateController::registrationPrefix($this->session), $data);
                }

                $this->count++;
            }
        });
    }

    public function rules(): array
    {
        return [
            'first_name' => 'required',
            'last_name' => 'required',
            'sex' => 'nullable|in:M,F,m,f',
            'registration_number' => 'nullable|distinct|unique:candidates,registration_number',
        ];
    }

    private function parseDate($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return ExcelDate::excelToDateTimeObject($value)->format('Y-m-d');
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
