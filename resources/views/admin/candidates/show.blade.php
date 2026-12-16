@extends('adminlte::page')

@section('title', 'Candidat')

@section('content_header')
<div class="d-flex justify-content-between">
    <h1>{{ $candidate->full_name }} <small class="text-muted">{{ $candidate->registration_number }}</small></h1>
    <a href="{{ route('admin.candidates.edit', $candidate) }}" class="btn btn-warning">Modifier</a>
</div>
@stop

@section('content')
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><strong>Identité</strong></div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-5">Sexe</dt><dd class="col-sm-7">{{ $candidate->sex ? $candidate->sex_label : '—' }}</dd>
                    <dt class="col-sm-5">Date de naissance</dt><dd class="col-sm-7">{{ $candidate->birthdate?->format('d/m/Y') ?? '—' }}</dd>
                    <dt class="col-sm-5">Lieu de naissance</dt><dd class="col-sm-7">{{ $candidate->birth_place ?? '—' }}</dd>
                    <dt class="col-sm-5">N° CNI</dt><dd class="col-sm-7">{{ $candidate->national_id ?? '—' }}</dd>
                    <dt class="col-sm-5">Téléphone</dt><dd class="col-sm-7">{{ $candidate->tel ?? '—' }}</dd>
                    <dt class="col-sm-5">N° ANO</dt><dd class="col-sm-7">{{ $candidate->ano_number ?? '—' }}</dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><strong>Inscription</strong></div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-5">Centre</dt><dd class="col-sm-7">{{ $candidate->centre->name ?? '—' }}</dd>
                    <dt class="col-sm-5">Examen</dt><dd class="col-sm-7">{{ $candidate->exam->title ?? '—' }}</dd>
                    <dt class="col-sm-5">Session</dt><dd class="col-sm-7">{{ $candidate->examSession->name ?? '—' }}</dd>
                    <dt class="col-sm-5">Statut</dt><dd class="col-sm-7">{{ ucfirst($candidate->status) }}</dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><strong>Notes</strong></div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0">
            <thead><tr><th>Compétence</th><th>Note /20</th><th>Présence</th><th>Validée</th></tr></thead>
            <tbody>
                @forelse($candidate->scores as $score)
                    <tr>
                        <td>{{ $score->competency->title ?? '—' }}</td>
                        <td>{{ $score->score ?? '—' }}</td>
                        <td>{{ $score->status }}</td>
                        <td>{{ $score->validated_at?->format('d/m/Y H:i') ?? 'Non' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted text-center">Aucune note.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><strong>Résultats</strong></div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0">
            <thead><tr><th>Session</th><th>Moyenne</th><th>Décision</th><th>Mention</th></tr></thead>
            <tbody>
                @forelse($candidate->results as $result)
                    <tr>
                        <td>{{ $result->session->name ?? $result->exam_session_id }}</td>
                        <td>{{ $result->total_score }}</td>
                        <td>{{ $result->decision }}</td>
                        <td>{{ $result->mention ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted text-center">Aucun résultat enregistré.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><strong>Documents</strong></div>
    <div class="card-body p-0">
        <ul class="list-group list-group-flush">
            @forelse($candidate->documents as $doc)
                <li class="list-group-item">
                    <a href="{{ route('admin.candidate_documents.download', $doc) }}">{{ $doc->type }} – {{ $doc->original_name ?? basename($doc->file_path) }}</a>
                </li>
            @empty
                <li class="list-group-item text-muted">Aucun document.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
