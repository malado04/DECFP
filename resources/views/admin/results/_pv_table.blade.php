{{-- Tableau du procès-verbal, partagé entre l'écran, l'impression et le PDF --}}
<table class="pv-table">
    <thead>
        <tr class="pv-header-1">
            <th rowspan="2">N°</th>
            <th rowspan="2">N° inscription</th>
            <th rowspan="2">Nom et prénom</th>
            <th rowspan="2">Sexe</th>
            @if($firstTourCompetencies->isNotEmpty())
                <th colspan="{{ $firstTourCompetencies->count() + 1 }}">Épreuves du 1er tour</th>
            @endif
            @if($secondTourCompetencies->isNotEmpty())
                <th colspan="{{ $secondTourCompetencies->count() }}">Épreuves du 2e tour</th>
            @endif
            <th rowspan="2">Moyenne /20</th>
            <th rowspan="2">Décision</th>
            <th rowspan="2">Mention</th>
        </tr>
        <tr class="pv-header-2">
            @foreach($firstTourCompetencies as $c)
                <th title="{{ $c->title }}">{{ $c->code ?? $c->title }}<br><small>poids {{ rtrim(rtrim(number_format($c->effective_weight, 2, ',', ''), '0'), ',') }}</small></th>
            @endforeach
            @if($firstTourCompetencies->isNotEmpty())
                <th>Moy. 1er tour</th>
            @endif
            @foreach($secondTourCompetencies as $c)
                <th title="{{ $c->title }}">{{ $c->code ?? $c->title }}<br><small>poids {{ rtrim(rtrim(number_format($c->effective_weight, 2, ',', ''), '0'), ',') }}</small></th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse($pvData as $i => $row)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $row['candidate']->registration_number }}</td>
                <td class="text-left">{{ $row['candidate']->full_name }}</td>
                <td>{{ $row['candidate']->sex }}</td>
                @foreach($firstTourCompetencies as $c)
                    @php $note = $row['scores'][$c->id] ?? null; @endphp
                    <td>{{ $note === null ? '—' : (is_numeric($note) ? number_format($note, 2, ',', ' ') : $note) }}</td>
                @endforeach
                @if($firstTourCompetencies->isNotEmpty())
                    <td class="pv-yellow">{{ number_format($row['moyenne_tour1'], 2, ',', ' ') }}</td>
                @endif
                @foreach($secondTourCompetencies as $c)
                    @php $note = $row['scores'][$c->id] ?? null; @endphp
                    <td>{{ $note === null ? '—' : (is_numeric($note) ? number_format($note, 2, ',', ' ') : $note) }}</td>
                @endforeach
                <td class="pv-green">{{ number_format($row['moyenne_generale'], 2, ',', ' ') }}</td>
                <td>{{ $row['decision'] }}</td>
                <td>{{ $row['mention'] ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="99">Aucune note saisie pour cette session.</td></tr>
        @endforelse
    </tbody>
</table>

<table class="pv-table" style="margin-top: 16px; width: auto;">
    <thead>
        <tr class="pv-header-2">
            <th></th><th>Inscrits</th><th>Présents</th><th>Admissibles</th><th>Admis</th><th>% admis / présents</th>
        </tr>
    </thead>
    <tbody>
        @foreach(['garcons' => 'Garçons', 'filles' => 'Filles', 'global' => 'Total'] as $key => $label)
            <tr>
                <th>{{ $label }}</th>
                <td>{{ $stats[$key]['inscrits'] }}</td>
                <td>{{ $stats[$key]['presents'] }}</td>
                <td>{{ $stats[$key]['admissibles'] }}</td>
                <td>{{ $stats[$key]['admis'] }}</td>
                <td>{{ number_format($stats[$key]['percent'], 2, ',', ' ') }} %</td>
            </tr>
        @endforeach
    </tbody>
</table>

<p style="font-size: 11px; margin-top: 8px;">
    Seuil d'admission : {{ number_format($passMark, 2, ',', ' ') }}/20. « — » : note non saisie (résultat INCOMPLET). « ABS » : absent (compté 0).
</p>
