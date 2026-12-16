@extends('adminlte::page')

@section('title', 'Procès-verbal')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h1 class="text-primary">PV – {{ $exam->title }}</h1>
    <div>
        <a href="{{ route('admin.results.pv', array_filter([$session1->id, $session2?->id])) }}" target="_blank" class="btn btn-outline-secondary">
            <i class="fas fa-print"></i> Version imprimable
        </a>
        <a href="{{ route('admin.results.export', array_filter([$session1->id, $session2?->id])) }}" class="btn btn-outline-danger">
            <i class="fas fa-file-pdf"></i> PDF
        </a>
        @hasanyrole('super-admin|ministere|centre-admin|jury')
            <form method="POST" action="{{ route('admin.results.recalculate', array_filter([$session1->id, $session2?->id])) }}" class="d-inline">
                @csrf
                <button class="btn btn-primary"><i class="fas fa-calculator"></i> Enregistrer les résultats</button>
            </form>
        @endhasanyrole
    </div>
</div>
@stop

@section('content')
    @foreach(['success', 'error'] as $type)
        @if(session($type))
            <div class="alert alert-{{ $type === 'error' ? 'danger' : 'success' }}">{{ session($type) }}</div>
        @endif
    @endforeach

    @include('admin.results._pv_styles')

    <div class="card">
        <div class="card-body">
            @include('admin.results._pv_header')
            <div class="table-responsive">
                @include('admin.results._pv_table')
            </div>
        </div>
    </div>
@endsection
