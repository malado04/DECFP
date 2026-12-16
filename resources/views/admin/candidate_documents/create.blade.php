@extends('adminlte::page')

@section('title', 'Ajouter un document')

@section('content_header')
<h1>Ajouter un document candidat</h1>
@stop

@section('content')
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif
<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.candidate_documents.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label for="candidate_id">Candidat</label>
                <select name="candidate_id" id="candidate_id" class="form-control" required>
                    @foreach($candidates as $c)
                        <option value="{{ $c->id }}" @selected(old('candidate_id', request('candidate_id')) == $c->id)>{{ $c->full_name }} ({{ $c->registration_number }})</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="type">Type de document</label>
                <input type="text" name="type" id="type" class="form-control" value="{{ old('type') }}" placeholder="Pièce d'identité, diplôme, attestation…" required>
            </div>
            <div class="form-group">
                <label for="file">Fichier (PDF, image, Word, Excel – 5 Mo max.)</label>
                <input type="file" name="file" id="file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" required>
            </div>
            <button class="btn btn-primary">Enregistrer</button>
            <a href="{{ route('admin.candidate_documents.index') }}" class="btn btn-secondary">Annuler</a>
        </form>
    </div>
</div>
@endsection
