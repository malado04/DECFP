<?php

namespace Tests\Feature\Decfp;

use App\Models\Candidate;
use App\Models\Centre;
use App\Models\Competency;
use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

abstract class DecfpTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super-admin', 'ministere', 'regional-admin', 'centre-admin', 'secretaire', 'jury', 'lecteur', 'etudiant'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }
    }

    protected function userWithRole(string $role, ?Centre $centre = null): User
    {
        $user = User::factory()->create(['centre_id' => $centre?->id, 'role' => $role, 'status' => 'active']);
        $user->assignRole($role);

        return $user;
    }

    /**
     * Crée une session avec deux compétences (coefficients 2 et 1) et un candidat.
     *
     * @return array{session: ExamSession, exam: Exam, c1: Competency, c2: Competency, candidate: Candidate}
     */
    protected function sessionWithCandidate(array $examAttributes = []): array
    {
        $exam = Exam::factory()->create($examAttributes + ['min_score' => 10]);
        $session = ExamSession::factory()->for($exam)->create();
        $c1 = Competency::factory()->for($exam)->create(['coefficient' => 2, 'round' => 1, 'order' => 1]);
        $c2 = Competency::factory()->for($exam)->create(['coefficient' => 1, 'round' => 1, 'order' => 2]);
        $candidate = Candidate::factory()->create(['exam_session_id' => $session->id]);

        return compact('session', 'exam', 'c1', 'c2', 'candidate');
    }
}
