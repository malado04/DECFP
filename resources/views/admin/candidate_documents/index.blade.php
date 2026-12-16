@extends('adminlte::page')

@section('title', 'Documents candidats')

@section('content_header')
<div class="d-flex justify-content-between">
    <h1>Documents candidats</h1>
    <a href="{{ route('admin.candidate_documents.create') }}" class="btn btn-success"><i class="fas fa-plus"></i> Ajouter</a>
</div>
@stop

@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="card">
    <div class="card-body table-responsive p-0">
        <table class="table table-striped mb-0">
            <thead><tr><th>Candidat</th><th>Centre</th><th>Type</th><th>Fichier</th><th>Ajouté le</th><th></th></tr></thead>
            <tbody>
                @forelse($documents as $doc)
                    <tr>
                        <td>{{ $doc->candidate->full_name ?? '—' }}</td>
                        <td>{{ $doc->candidate->centre->name ?? '—' }}</td>
                        <td>{{ $doc->type }}</td>
                        <td><a href="{{ route('admin.candidate_documents.download', $doc) }}">{{ $doc->original_name ?? basename($doc->file_path) }}</a></td>
                        <td>{{ $doc->created_at?->format('d/m/Y') }}</td>
                        <td class="text-right">
                            <form method="POST" action="{{ route('admin.candidate_documents.destroy', $doc) }}" onsubmit="return confirm('Supprimer ce document ?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">Aucun document.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $documents->links() }}</div>
</div>
@endsection
