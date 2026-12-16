<?php

namespace Tests\Feature\Decfp;

use App\Models\Candidate;
use App\Models\CcpWeight;
use App\Models\Competency;
use App\Models\ExamSession;
use App\Models\Result;
use App\Models\Score;
use App\Services\ResultService;
use RuntimeException;

class ResultServiceTest extends DecfpTestCase
{
    private function score(ExamSession $session, Candidate $candidate, Competency $c, ?float $value, string $status = 'present', bool $validated = true): Score
    {
        return Score::create([
            'exam_session_id' => $session->id, 'candidate_id' => $candidate->id, 'competency_id' => $c->id,
            'score' => $value, 'status' => $status, 'validated_at' => $validated ? now() : null,
        ]);
    }

    private function row(array $pv, Candidate $candidate): array
    {
        return collect($pv)->first(fn ($r) => $r['candidate']->id === $candidate->id);
    }

    public function test_weighted_average_uses_coefficients(): void
    {
        ['session' => $s, 'c1' => $c1, 'c2' => $c2, 'candidate' => $cand] = $this->sessionWithCandidate();
        $this->score($s, $cand, $c1, 12); // coef 2
        $this->score($s, $cand, $c2, 6);  // coef 1

        $row = $this->row(app(ResultService::class)->buildPvData($s), $cand);

        $this->assertSame(10.0, $row['moyenne_generale']); // (24 + 6) / 3
        $this->assertSame(ResultService::ADMIS, $row['decision']);
        $this->assertSame('PASSABLE', $row['mention']);
    }

    public function test_ccp_weight_overrides_coefficient(): void
    {
        ['session' => $s, 'exam' => $exam, 'c1' => $c1, 'c2' => $c2, 'candidate' => $cand] = $this->sessionWithCandidate();
        CcpWeight::create(['exam_id' => $exam->id, 'competency_id' => $c1->id, 'weight' => 25]);
        CcpWeight::create(['exam_id' => $exam->id, 'competency_id' => $c2->id, 'weight' => 75]);
        $this->score($s, $cand, $c1, 20);
        $this->score($s, $cand, $c2, 8);

        $row = $this->row(app(ResultService::class)->buildPvData($s), $cand);

        $this->assertSame(11.0, $row['moyenne_generale']); // (20×25 + 8×75) / 100
    }

    public function test_absent_counts_as_zero_and_below_pass_mark_is_ajourne(): void
    {
        ['session' => $s, 'c1' => $c1, 'c2' => $c2, 'candidate' => $cand] = $this->sessionWithCandidate();
        $this->score($s, $cand, $c1, 14);
        $this->score($s, $cand, $c2, null, 'absent');

        $row = $this->row(app(ResultService::class)->buildPvData($s), $cand);

        $this->assertEqualsWithDelta(9.33, $row['moyenne_generale'], 0.001); // 28 / 3
        $this->assertSame(ResultService::AJOURNE, $row['decision']);
        $this->assertNull($row['mention']);
        $this->assertSame('ABS', $row['scores'][$c2->id]);
    }

    public function test_missing_score_makes_result_incomplete(): void
    {
        ['session' => $s, 'c1' => $c1, 'candidate' => $cand] = $this->sessionWithCandidate();
        $this->score($s, $cand, $c1, 18);

        $row = $this->row(app(ResultService::class)->buildPvData($s), $cand);

        $this->assertSame(ResultService::INCOMPLET, $row['decision']);
        $this->assertFalse($row['complete']);
    }

    public function test_pass_mark_is_inclusive(): void
    {
        ['session' => $s, 'c1' => $c1, 'c2' => $c2, 'candidate' => $cand] = $this->sessionWithCandidate(['min_score' => 12]);
        $this->score($s, $cand, $c1, 12);
        $this->score($s, $cand, $c2, 12);

        $row = $this->row(app(ResultService::class)->buildPvData($s), $cand);

        $this->assertSame(ResultService::ADMIS, $row['decision']);
    }

    public function test_second_session_keeps_best_score_instead_of_adding(): void
    {
        ['session' => $s1, 'exam' => $exam, 'c1' => $c1, 'c2' => $c2, 'candidate' => $cand] = $this->sessionWithCandidate();
        $s2 = ExamSession::factory()->for($exam)->create(['centre_id' => $s1->centre_id, 'type' => 'rattrapage']);
        $this->score($s1, $cand, $c1, 6);
        $this->score($s1, $cand, $c2, 12);
        $this->score($s2, $cand, $c1, 11);

        $row = $this->row(app(ResultService::class)->buildPvData($s1, $s2), $cand);

        $this->assertSame(11.0, $row['scores'][$c1->id]);
        $this->assertSame(11.33, $row['moyenne_generale']); // (22 + 12) / 3
    }

    public function test_replace_rule_takes_second_session_score(): void
    {
        config(['decfp.second_session_rule' => 'replace']);
        ['session' => $s1, 'exam' => $exam, 'c1' => $c1, 'c2' => $c2, 'candidate' => $cand] = $this->sessionWithCandidate();
        $s2 = ExamSession::factory()->for($exam)->create(['centre_id' => $s1->centre_id, 'type' => 'rattrapage']);
        $this->score($s1, $cand, $c1, 15);
        $this->score($s1, $cand, $c2, 10);
        $this->score($s2, $cand, $c1, 9);

        $row = $this->row(app(ResultService::class)->buildPvData($s1, $s2), $cand);

        $this->assertSame(9.0, $row['scores'][$c1->id]);
    }

    public function test_sessions_of_different_exams_are_refused(): void
    {
        ['session' => $s1] = $this->sessionWithCandidate();
        $other = ExamSession::factory()->create();

        $this->expectException(RuntimeException::class);
        app(ResultService::class)->buildPvData($s1, $other);
    }

    public function test_recalculation_requires_validated_scores_and_is_idempotent(): void
    {
        ['session' => $s, 'c1' => $c1, 'c2' => $c2, 'candidate' => $cand] = $this->sessionWithCandidate();
        $this->score($s, $cand, $c1, 15);
        $pending = $this->score($s, $cand, $c2, 15, 'present', false);
        $service = app(ResultService::class);

        try {
            $service->recalculateAndSave($s);
            $this->fail('Le recalcul aurait dû être refusé.');
        } catch (RuntimeException) {
            $this->assertSame(0, Result::count());
        }

        $pending->update(['validated_at' => now()]);
        $service->recalculateAndSave($s);
        $service->recalculateAndSave($s);

        $this->assertSame(1, Result::count());
        $result = Result::first();
        $this->assertEquals(15, $result->total_score);
        $this->assertSame('BIEN', $result->mention);
    }

    public function test_stats_count_by_sex(): void
    {
        ['session' => $s, 'c1' => $c1, 'c2' => $c2, 'candidate' => $cand] = $this->sessionWithCandidate();
        $cand->update(['sex' => 'F']);
        $boy = Candidate::factory()->create(['exam_session_id' => $s->id, 'sex' => 'M']);
        foreach ([[$cand, 15], [$boy, 5]] as [$c, $v]) {
            $this->score($s, $c, $c1, $v);
            $this->score($s, $c, $c2, $v);
        }

        $service = app(ResultService::class);
        $stats = $service->getStats($service->buildPvData($s));

        $this->assertSame(1, $stats['filles']['admis']);
        $this->assertSame(0, $stats['garcons']['admis']);
        $this->assertSame(2, $stats['global']['presents']);
        $this->assertEquals(50, $stats['global']['percent']);
    }
}
