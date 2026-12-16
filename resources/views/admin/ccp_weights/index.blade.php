@extends('adminlte::page')

@section('title', 'Pondérations CCP')

@section('content_header')
<h1>Pondérations CCP</h1>
@stop

@section('content')
<div class="card">
    <div class="card-body p-0">
        <table class="table table-striped mb-0">
            <thead><tr><th>Examen</th><th>Compétences</th><th>Total des pondérations</th><th></th></tr></thead>
            <tbody>
                @forelse($exams as $exam)
                    <tr>
                        <td>{{ $exam->title }} <small class="text-muted">{{ $exam->code }}</small></td>
                        <td>{{ $exam->competencies_count }}</td>
                        <td>
                            @php $total = (float) $exam->weights_total; @endphp
                            <span class="badge {{ abs($total - 100) < 0.01 ? 'badge-success' : 'badge-warning' }}">{{ number_format($total, 2, ',', ' ') }} %</span>
                        </td>
                        <td class="text-right"><a href="{{ route('admin.ccp.weights.edit', $exam) }}" class="btn btn-sm btn-primary">Modifier</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted">Aucun examen.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer text-muted small">Sans pondération CCP, le calcul des moyennes utilise le coefficient de chaque compétence.</div>
</div>
@endsection
