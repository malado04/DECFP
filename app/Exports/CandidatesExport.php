<?php

namespace App\Exports;

use App\Models\Candidate;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CandidatesExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(private int $centreId) {}

    public function query()
    {
        return Candidate::where('centre_id', $this->centreId)->with(['exam', 'examSession'])->orderBy('last_name');
    }

    public function map($candidate): array
    {
        return [
            $candidate->registration_number,
            $candidate->first_name,
            $candidate->last_name,
            $candidate->sex,
            $candidate->birthdate?->format('d/m/Y'),
            $candidate->national_id,
            $candidate->exam?->title,
            $candidate->examSession?->name,
            $candidate->status,
        ];
    }

    public function headings(): array
    {
        return ['N° inscription', 'Prénom', 'Nom', 'Sexe', 'Date de naissance', 'N° CNI', 'Examen', 'Session', 'Statut'];
    }
}
