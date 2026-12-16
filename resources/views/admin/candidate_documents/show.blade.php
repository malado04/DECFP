@extends('adminlte::page')

@section('title', 'Document')

@section('content_header')
<h1>{{ $candidate_document->type }}</h1>
@stop

@section('content')
<div class="card">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Candidat</dt><dd class="col-sm-9">{{ $candidate_document->candidate->full_name ?? '—' }}</dd>
            <dt class="col-sm-3">Code</dt><dd class="col-sm-9">{{ $candidate_document->code ?? '—' }}</dd>
            <dt class="col-sm-3">Fichier</dt>
            <dd class="col-sm-9"><a href="{{ route('admin.candidate_documents.download', $candidate_document) }}">{{ $candidate_document->original_name ?? basename($candidate_document->file_path) }}</a></dd>
            <dt class="col-sm-3">Ajouté le</dt><dd class="col-sm-9">{{ $candidate_document->created_at?->format('d/m/Y H:i') }}</dd>
        </dl>
    </div>
</div>
@endsection
