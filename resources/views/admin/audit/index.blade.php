@extends('adminlte::page')

@section('title', "Journal d'audit")

@section('content_header')
<h1>Journal d'audit</h1>
@stop

@section('content')
<div class="card">
    <div class="card-header">
        <form method="GET" class="form-inline">
            <select name="type" class="form-control form-control-sm mr-2">
                <option value="">Tous les objets</option>
                @foreach($types as $type)
                    <option value="{{ $type }}" @selected(request('type') === $type)>{{ class_basename($type) }}</option>
                @endforeach
            </select>
            <select name="action" class="form-control form-control-sm mr-2">
                <option value="">Toutes les actions</option>
                @foreach(['created' => 'Création', 'updated' => 'Modification', 'deleted' => 'Suppression', 'restored' => 'Restauration'] as $key => $label)
                    <option value="{{ $key }}" @selected(request('action') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn btn-sm btn-primary">Filtrer</button>
        </form>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-striped mb-0">
            <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Objet</th><th>Champs</th><th>IP</th><th></th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $log->user->name ?? 'Système' }}</td>
                        <td>{{ $log->action }}</td>
                        <td>{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</td>
                        <td class="small">{{ collect($log->changes)->keys()->take(6)->join(', ') }}</td>
                        <td>{{ $log->ip }}</td>
                        <td><a href="{{ route('admin.audit.show', $log) }}" class="btn btn-xs btn-outline-primary">Détail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted">Aucune entrée.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $logs->links() }}</div>
</div>
@endsection
