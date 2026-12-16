<?php

namespace Tests\Feature\Decfp;

use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\Centre;
use App\Models\ExamSession;
use App\Models\Score;

class ScoreTest extends DecfpTestCase
{
    public function test_jury_saves_and_validates_scores_of_its_centre(): void
    {
        ['session' => $session, 'c1' => $c1, 'c2' => $c2, 'candidate' => $candidate] = $this->sessionWithCandidate();
        $jury = $this->userWithRole('jury', Centre::find($session->centre_id));

        $this->actingAs($jury)->post('/admin/scores', [
            'exam_session_id' => $session->id,
            'scores' => [$candidate->id => [
                $c1->id => ['score' => 12, 'status' => 'present'],
                $c2->id => ['score' => null, 'status' => 'absent'],
            ]],
        ])->assertRedirect();

        $this->assertSame(2, Score::count());
        $this->assertNull(Score::where('competency_id', $c2->id)->value('score'));

        $this->actingAs($jury)->postJson('/admin/scores/validate', [
            'exam_session_id' => $session->id, 'candidate_id' => $candidate->id,
            'competency_id' => $c1->id, 'score' => 13, 'status' => 'present',
        ])->assertOk();

        $score = Score::where('competency_id', $c1->id)->first();
        $this->assertEquals(13, $score->score);
        $this->assertNotNull($score->validated_at);
        $this->assertSame($jury->id, $score->validated_by);

        // Une note validée n'est plus modifiable par la saisie en masse
        $this->actingAs($jury)->post('/admin/scores', [
            'exam_session_id' => $session->id,
            'scores' => [$candidate->id => [$c1->id => ['score' => 2, 'status' => 'present']]],
        ]);
        $this->assertEquals(13, $score->fresh()->score);
    }

    public function test_scores_above_twenty_are_rejected(): void
    {
        ['session' => $session, 'c1' => $c1, 'candidate' => $candidate] = $this->sessionWithCandidate();
        $jury = $this->userWithRole('jury', Centre::find($session->centre_id));

        $this->actingAs($jury)->post('/admin/scores', [
            'exam_session_id' => $session->id,
            'scores' => [$candidate->id => [$c1->id => ['score' => 25, 'status' => 'present']]],
        ])->assertSessionHasErrors();

        $this->assertSame(0, Score::count());
    }

    public function test_jury_cannot_score_another_centre(): void
    {
        ['session' => $session, 'c1' => $c1, 'candidate' => $candidate] = $this->sessionWithCandidate();
        $jury = $this->userWithRole('jury', Centre::factory()->create());

        $this->actingAs($jury)->postJson('/admin/scores/validate', [
            'exam_session_id' => $session->id, 'candidate_id' => $candidate->id,
            'competency_id' => $c1->id, 'score' => 20, 'status' => 'present',
        ])->assertForbidden();
    }

    public function test_candidate_of_another_session_is_refused(): void
    {
        ['session' => $session, 'c1' => $c1] = $this->sessionWithCandidate();
        $intruder = Candidate::factory()->create(['exam_session_id' => ExamSession::factory()->create(['centre_id' => $session->centre_id])->id]);
        $jury = $this->userWithRole('jury', Centre::find($session->centre_id));

        $this->actingAs($jury)->postJson('/admin/scores/validate', [
            'exam_session_id' => $session->id, 'candidate_id' => $intruder->id,
            'competency_id' => $c1->id, 'score' => 20, 'status' => 'present',
        ])->assertUnprocessable();
    }

    public function test_only_ministry_can_unlock_a_validated_score(): void
    {
        ['session' => $session, 'c1' => $c1, 'candidate' => $candidate] = $this->sessionWithCandidate();
        Score::factory()->create([
            'exam_session_id' => $session->id, 'candidate_id' => $candidate->id, 'competency_id' => $c1->id,
            'validated_at' => now(),
        ]);
        $payload = ['exam_session_id' => $session->id, 'candidate_id' => $candidate->id, 'competency_id' => $c1->id];

        $this->actingAs($this->userWithRole('jury', Centre::find($session->centre_id)))
            ->postJson('/admin/scores/unlock', $payload)->assertForbidden();

        $this->actingAs($this->userWithRole('ministere'))
            ->postJson('/admin/scores/unlock', $payload)->assertOk();

        $this->assertNull(Score::first()->validated_at);
    }

    public function test_score_changes_are_written_to_the_audit_log(): void
    {
        ['session' => $session, 'c1' => $c1, 'candidate' => $candidate] = $this->sessionWithCandidate();
        $jury = $this->userWithRole('jury', Centre::find($session->centre_id));

        $this->actingAs($jury)->post('/admin/scores', [
            'exam_session_id' => $session->id,
            'scores' => [$candidate->id => [$c1->id => ['score' => 11, 'status' => 'present']]],
        ]);

        $log = AuditLog::where('auditable_type', (new Score)->getMorphClass())->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('created', $log->action);
        $this->assertSame($jury->id, $log->user_id);
        $this->assertEquals(11, $log->changes['score']);
    }
}
