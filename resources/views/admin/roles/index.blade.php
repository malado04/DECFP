@extends('adminlte::page')

@section('title', 'Rôles')

@section('content_header')
<h1>Rôles</h1>
@stop

@section('content')
<div class="card">
    <div class="card-body p-0">
        <table class="table table-striped mb-0">
            <thead><tr><th>Rôle</th><th>Utilisateurs</th><th>Permissions</th><th></th></tr></thead>
            <tbody>
                @foreach($roles as $role)
                    <tr>
                        <td>{{ $role->name }}</td>
                        <td>{{ $role->users_count }}</td>
                        <td>{{ $role->permissions->pluck('name')->join(', ') ?: '—' }}</td>
                        <td class="text-right"><a href="{{ route('admin.roles.show', $role) }}" class="btn btn-sm btn-outline-primary">Voir</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer text-muted small">Les rôles et leurs droits sont définis dans le code (routes et seeders), pas modifiables en ligne.</div>
</div>
@endsection
