<?php

/*
|--------------------------------------------------------------------------
| Règles de calcul des résultats DECFP
|--------------------------------------------------------------------------
| Ces valeurs sont à faire valider par la Direction des Examens et Concours.
*/

return [
    // Échelle de notation (notes et moyennes sur 20).
    'max_score' => 20,

    // Seuil d'admission par défaut quand l'examen n'en définit pas.
    'default_pass_mark' => 10,

    // Compétence notée dans les deux sessions (normale + rattrapage / 2e tour) :
    // 'best'    => on garde la meilleure des deux notes ;
    // 'replace' => la note de la seconde session remplace la première.
    'second_session_rule' => env('DECFP_SECOND_SESSION_RULE', 'best'),

    // Seuils des mentions (moyenne minimale => libellé), du plus haut au plus bas.
    'mentions' => [
        16 => 'TRÈS BIEN',
        14 => 'BIEN',
        12 => 'ASSEZ BIEN',
        10 => 'PASSABLE',
    ],
];
