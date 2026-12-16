<div class="pv-head">
    <h4>République du Sénégal</h4>
    <h6>Un Peuple – Un But – Une Foi</h6>
    <h5>Ministère de l'Emploi, de la Formation professionnelle et technique</h5>
    <h5>Direction des Examens et Concours</h5>
    <h4 style="margin-top: 12px;">Procès-verbal – {{ $exam->title }}</h4>
    <h5>
        {{ $session1->name }} ({{ $session1->academic_year }})
        @if($session2) + {{ $session2->name }} @endif
        – Centre : {{ $centre->name }}
    </h5>
</div>
