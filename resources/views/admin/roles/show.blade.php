@extends('adminlte::page')

@section('title', 'Rôle '.$role->name)

@section('content_header')
<h1>Rôle : {{ $role->name }}</h1>
@stop

@section('content')
<div class="card">
    <div class="card-header">Permissions : {{ $role->permissions->pluck('name')->join(', ') ?: '—' }}</div>
    <div class="card-body p-0">
        <table class="table table-striped mb-0">
            <thead><tr><th>Nom</th><th>Email</th><th>Centre</th><th>Statut</th></tr></thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td><a href="{{ route('admin.users.show', $user) }}">{{ $user->name ?: $user->full_name }}</a></td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->centre->name ?? '—' }}</td>
                        <td>{{ $user->status }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted">Aucun utilisateur.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $users->links() }}</div>
</div>
@endsection
