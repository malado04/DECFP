@extends('adminlte::page')

@section('title', 'Utilisateur')

@section('content_header')
<div class="d-flex justify-content-between">
    <h1>{{ $user->name ?: $user->full_name }}</h1>
    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-warning">Modifier</a>
</div>
@stop

@section('content')
<div class="card">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Email</dt><dd class="col-sm-9">{{ $user->email }}</dd>
            <dt class="col-sm-3">Rôles</dt><dd class="col-sm-9">{{ $user->getRoleNames()->join(', ') ?: '—' }}</dd>
            <dt class="col-sm-3">Centre</dt><dd class="col-sm-9">{{ $user->centre->name ?? '—' }}</dd>
            <dt class="col-sm-3">Téléphone</dt><dd class="col-sm-9">{{ $user->phone ?? '—' }}</dd>
            <dt class="col-sm-3">Statut</dt><dd class="col-sm-9">{{ $user->status }}</dd>
            <dt class="col-sm-3">Créé le</dt><dd class="col-sm-9">{{ $user->created_at?->format('d/m/Y H:i') }}</dd>
        </dl>
    </div>
</div>
@endsection
