<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>PV – {{ $exam->title }}</title>
    @include('admin.results._pv_styles')
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    @empty($pdf)
        <p class="no-print"><button onclick="window.print()">Imprimer</button></p>
    @endempty

    @include('admin.results._pv_header')
    @include('admin.results._pv_table')

    <table class="pv-signatures">
        <tr>
            <td>Le Secrétaire<br><br><br>{{ $secretaire->name ?? '' }}</td>
            <td>Le Président du jury<br><br><br></td>
        </tr>
    </table>

    <p style="font-size: 9px; margin-top: 20px;">Édité le {{ now()->format('d/m/Y à H:i') }}</p>
</body>
</html>
