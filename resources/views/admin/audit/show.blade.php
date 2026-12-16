@extends('adminlte::page')

@section('title', "Entrée d'audit")

@section('content_header')
<h1>{{ $audit->action }} – {{ class_basename($audit->auditable_type) }} #{{ $audit->auditable_id }}</h1>
@stop

@section('content')
<div class="card">
    <div class="card-body">
        <dl class="row">
            <dt class="col-sm-3">Date</dt><dd class="col-sm-9">{{ $audit->created_at?->format('d/m/Y H:i:s') }}</dd>
            <dt class="col-sm-3">Utilisateur</dt><dd class="col-sm-9">{{ $audit->user->name ?? 'Système' }} {{ $audit->user?->email ? '('.$audit->user->email.')' : '' }}</dd>
            <dt class="col-sm-3">Adresse IP</dt><dd class="col-sm-9">{{ $audit->ip ?? '—' }}</dd>
            <dt class="col-sm-3">Navigateur</dt><dd class="col-sm-9 small">{{ $audit->user_agent ?? '—' }}</dd>
        </dl>
        <table class="table table-sm table-bordered">
            <thead><tr><th>Champ</th><th>Avant</th><th>Après</th></tr></thead>
            <tbody>
                @foreach($audit->changes ?? [] as $field => $value)
                    <tr>
                        <td>{{ $field }}</td>
                        @if(is_array($value) && array_key_exists('old', $value))
                            <td>{{ is_scalar($value['old']) || $value['old'] === null ? ($value['old'] ?? '—') : json_encode($value['old']) }}</td>
                            <td>{{ is_scalar($value['new']) || $value['new'] === null ? ($value['new'] ?? '—') : json_encode($value['new']) }}</td>
                        @else
                            <td>—</td>
                            <td>{{ is_scalar($value) || $value === null ? ($value ?? '—') : json_encode($value) }}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
