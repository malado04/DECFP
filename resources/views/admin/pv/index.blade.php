@extends('adminlte::page')

@section('title', 'Procès-verbaux')

@section('content_header')
<h1>Procès-verbaux</h1>
@stop

@section('content')
<div class="card">
    <div class="card-body table-responsive p-0">
        <table class="table table-striped table-hover mb-0">
            <thead>
                <tr>
                    <th>Examen</th>
                    <th>Session</th>
                    <th>Année</th>
                    <th>Centre</th>
                    <th>Candidats</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($sessions as $session)
                    <tr>
                        <td>{{ $session->exam->title ?? '—' }}</td>
                        <td>{{ $session->name }} <span class="badge badge-secondary">{{ $session->type }}</span></td>
                        <td>{{ $session->academic_year }}</td>
                        <td>{{ $session->centre->name ?? '—' }}</td>
                        <td>{{ $session->candidates_count }}</td>
                        <td class="text-right">
                            <a href="{{ route('admin.results.index', $session->id) }}" class="btn btn-sm btn-primary">Voir le PV</a>
                            <a href="{{ route('admin.results.export', $session->id) }}" class="btn btn-sm btn-outline-danger">PDF</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">Aucune session.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $sessions->links() }}</div>
</div>
@endsection
