<?php

namespace App\Services;

use App\Models\Competency;
use App\Models\ExamSession;
use App\Models\Result;
use App\Models\Score;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Calcul des résultats et des données de procès-verbal.
 *
 * Règles appliquées (voir config/decfp.php) :
 *  - notes sur 20 ; poids d'une compétence = pondération CCP si elle existe, sinon son coefficient ;
 *  - une compétence notée dans les deux sessions : meilleure note (ou note de la 2e session selon la config) ;
 *  - un candidat absent à une épreuve a 0 pour cette épreuve ;
 *  - une note non saisie rend le résultat « INCOMPLET » (pas de décision) ;
 *  - ADMIS si la moyenne générale atteint le seuil de l'examen, sinon AJOURNÉ ;
 *  - ADMISSIBLE si la moyenne des compétences du 1er tour atteint le seuil ;
 *  - mention seulement pour les admis.
 */
class ResultService
{
    public const ADMIS = 'ADMIS';

    public const AJOURNE = 'AJOURNÉ';

    public const INCOMPLET = 'INCOMPLET';

    /**
     * Compétences de l'examen avec leur poids effectif.
     */
    public function competencies(ExamSession $session): Collection
    {
        return $session->exam->competencies()
            ->with(['ccpWeight', 'group'])
            ->orderBy('round')
            ->orderBy('order')
            ->get()
            ->each(function (Competency $c) {
                $c->effective_weight = (float) ($c->ccpWeight?->weight ?? $c->coefficient ?? 1);
                $c->group_label = $c->group?->name ?? 'Sans groupe';
            });
    }

    /**
     * Construit une ligne par candidat avec notes, moyennes, décision et mention.
     */
    public function buildPvData(ExamSession $session1, ?ExamSession $session2 = null): array
    {
        $this->assertSameExam($session1, $session2);

        $exam = $session1->exam;
        $passMark = (float) ($exam->min_score ?: config('decfp.default_pass_mark'));
        $competencies = $this->competencies($session1);
        $sessionIds = array_filter([$session1->id, $session2?->id]);

        $scores = Score::whereIn('exam_session_id', $sessionIds)
            ->with('candidate')
            ->get()
            ->groupBy('candidate_id');

        $pv = [];

        foreach ($scores as $candidateScores) {
            $candidate = $candidateScores->first()->candidate;
            if (! $candidate) {
                continue;
            }

            $byCompetency = $candidateScores->groupBy('competency_id');
            $notes = [];
            $complete = true;
            $present = false;

            foreach ($competencies as $c) {
                $note = $this->pickScore($byCompetency->get($c->id, collect()), $session2?->id);
                if ($note === null) {
                    $complete = false;
                }
                if ($note !== null && ! $note['absent']) {
                    $present = true;
                }
                $notes[$c->id] = $note;
            }

            $general = $this->weightedAverage($competencies, $notes);
            $tour1 = $this->weightedAverage($competencies->where('round', 1), $notes);
            $groups = $competencies->groupBy('group_label')
                ->map(fn ($group) => $this->weightedAverage($group, $notes))
                ->all();

            $decision = ! $complete ? self::INCOMPLET : ($general['average'] >= $passMark ? self::ADMIS : self::AJOURNE);

            $pv[] = [
                'candidate' => $candidate,
                'scores' => collect($notes)->map(fn ($n) => $n === null ? null : ($n['absent'] ? 'ABS' : $n['score']))->all(),
                'groups' => $groups,
                'total_general' => $general['total'],
                'moyenne_generale' => $general['average'],
                'moyenne_tour1' => $tour1['average'],
                'present' => $present,
                'complete' => $complete,
                'admissible' => $complete && $tour1['average'] >= $passMark,
                'decision' => $decision,
                'mention' => $decision === self::ADMIS ? $this->getMention($general['average']) : null,
            ];
        }

        usort($pv, fn ($a, $b) => strcmp($a['candidate']->last_name.$a['candidate']->first_name, $b['candidate']->last_name.$b['candidate']->first_name));

        return $pv;
    }

    /**
     * Choisit la note retenue d'une compétence parmi les sessions.
     *
     * @return array{score: float, absent: bool}|null
     */
    private function pickScore(Collection $scores, ?int $secondSessionId): ?array
    {
        $usable = $scores
            ->filter(fn (Score $s) => $s->status === 'absent' || $s->score !== null)
            ->map(fn (Score $s) => [
                'score' => $s->status === 'absent' ? 0.0 : (float) $s->score,
                'absent' => $s->status === 'absent',
                'session' => $s->exam_session_id,
            ]);

        if ($usable->isEmpty()) {
            return null;
        }

        if (config('decfp.second_session_rule') === 'replace' && $secondSessionId) {
            $second = $usable->firstWhere('session', $secondSessionId);
            if ($second) {
                return ['score' => $second['score'], 'absent' => $second['absent']];
            }
        }

        $best = $usable->sortByDesc('score')->first();

        return ['score' => $best['score'], 'absent' => $best['absent']];
    }

    /**
     * Moyenne pondérée sur un ensemble de compétences (les notes manquantes sont ignorées).
     *
     * @return array{total: float, weight: float, average: float}
     */
    private function weightedAverage(Collection $competencies, array $notes): array
    {
        $total = 0.0;
        $weight = 0.0;

        foreach ($competencies as $c) {
            $note = $notes[$c->id] ?? null;
            if ($note === null) {
                continue;
            }
            $total += $note['score'] * $c->effective_weight;
            $weight += $c->effective_weight;
        }

        return [
            'total' => round($total, 2),
            'weight' => $weight,
            'average' => $weight > 0 ? round($total / $weight, 2) : 0.0,
        ];
    }

    public function getMention(float $moyenne): ?string
    {
        foreach (config('decfp.mentions') as $threshold => $label) {
            if ($moyenne >= $threshold) {
                return $label;
            }
        }

        return null;
    }

    /**
     * Recalcule et enregistre les résultats (sur la dernière session fournie).
     *
     * @throws RuntimeException si des notes ne sont pas encore validées
     */
    public function recalculateAndSave(ExamSession $session1, ?ExamSession $session2 = null): int
    {
        $this->assertSameExam($session1, $session2);

        $sessionIds = array_filter([$session1->id, $session2?->id]);
        $pending = Score::whereIn('exam_session_id', $sessionIds)->whereNull('validated_at')->count();
        if ($pending > 0) {
            throw new RuntimeException("$pending note(s) ne sont pas encore validées par le jury.");
        }

        $pv = $this->buildPvData($session1, $session2);
        $target = $session2 ?? $session1;

        return DB::transaction(function () use ($pv, $target) {
            Result::where('exam_session_id', $target->id)->delete();

            foreach ($pv as $row) {
                Result::create([
                    'exam_session_id' => $target->id,
                    'candidate_id' => $row['candidate']->id,
                    'total_score' => $row['moyenne_generale'],
                    'decision' => $row['decision'],
                    'mention' => $row['mention'],
                    'breakdown' => [
                        'scores' => $row['scores'],
                        'groups' => $row['groups'],
                        'moyenne_tour1' => $row['moyenne_tour1'],
                        'admissible' => $row['admissible'],
                    ],
                ]);
            }

            return count($pv);
        });
    }

    /**
     * Statistiques du PV par sexe.
     */
    public function getStats(array $pvData): array
    {
        $rows = collect($pvData);
        $build = function (Collection $rows) {
            $presents = $rows->where('present', true)->count();
            $admis = $rows->where('decision', self::ADMIS)->count();

            return [
                'inscrits' => $rows->count(),
                'presents' => $presents,
                'admissibles' => $rows->where('admissible', true)->count(),
                'admis' => $admis,
                'percent' => $presents > 0 ? round($admis * 100 / $presents, 2) : 0,
            ];
        };

        return [
            'garcons' => $build($rows->filter(fn ($r) => $r['candidate']->sex === 'M')),
            'filles' => $build($rows->filter(fn ($r) => $r['candidate']->sex === 'F')),
            'global' => $build($rows),
        ];
    }

    private function assertSameExam(ExamSession $session1, ?ExamSession $session2): void
    {
        if ($session2 && $session2->exam_id !== $session1->exam_id) {
            throw new RuntimeException('Les deux sessions doivent concerner le même examen.');
        }
    }
}
