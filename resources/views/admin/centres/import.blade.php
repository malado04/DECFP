@extends('adminlte::page')

@section('title', 'Importer des candidats')

@section('content_header')
    <h1>Importer des candidats – {{ $centre->name }}</h1>
@stop

@section('content')
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <p class="text-muted">
                Colonnes attendues (ligne d'en-tête) : <code>first_name</code>, <code>last_name</code>, <code>sex</code> (M/F),
                <code>birthdate</code>, <code>birth_place</code>, <code>national_id</code>, <code>tel</code>,
                <code>registration_number</code> (facultatif, généré sinon).
            </p>
            <form action="{{ route('admin.centres.candidates.import', $centre->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="form-group">
                    <label for="exam_session_id">Session d'examen</label>
                    <select name="exam_session_id" id="exam_session_id" class="form-control" required>
                        @foreach($sessions as $session)
                            <option value="{{ $session->id }}" @selected(old('exam_session_id') == $session->id)>
                                {{ $session->exam->title ?? '' }} – {{ $session->name }} ({{ $session->academic_year }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="file">Fichier Excel / CSV (5 Mo max.)</label>
                    <input type="file" name="file" id="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                </div>
                <button type="submit" class="btn btn-primary">Importer</button>
                <a href="{{ route('admin.centres.show', $centre) }}" class="btn btn-secondary">Annuler</a>
            </form>
        </div>
    </div>
@stop
