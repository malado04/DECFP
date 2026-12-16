<?php

namespace Tests\Feature\Decfp;

use App\Models\Candidate;
use App\Models\Centre;
use App\Models\ExamSession;
use App\Models\Score;
use App\Models\SessionDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PagesTest extends DecfpTestCase
{
    public function test_results_pv_and_pdf_render(): void
    {
        ['session' => $s, 'c1' => $c1, 'c2' => $c2, 'candidate' => $cand] = $this->sessionWithCandidate();
        Score::factory()->create(['exam_session_id' => $s->id, 'candidate_id' => $cand->id, 'competency_id' => $c1->id, 'score' => 14]);
        Score::factory()->create(['exam_session_id' => $s->id, 'candidate_id' => $cand->id, 'competency_id' => $c2->id, 'score' => 8]);
        $admin = $this->userWithRole('super-admin');

        $this->actingAs($admin)->get("/admin/results/{$s->id}")->assertOk()->assertSee($cand->registration_number)->assertSee('12,00');
        $this->actingAs($admin)->get("/admin/results/{$s->id}/pv")->assertOk()->assertSee('Procès-verbal');
        $this->actingAs($admin)->get("/admin/results/{$s->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_main_pages_render_for_super_admin(): void
    {
        ['session' => $s, 'exam' => $exam, 'candidate' => $cand] = $this->sessionWithCandidate();
        $admin = $this->userWithRole('super-admin');

        foreach ([
            '/admin/dashboard/admin', '/admin/dashboard/ministere', '/admin/centres', "/admin/centres/{$s->centre_id}",
            '/admin/exams', "/admin/exams/{$exam->id}", '/admin/exam_sessions', "/admin/exam_sessions/{$s->id}",
            "/admin/exam_sessions/{$s->id}/showM", '/admin/candidates', "/admin/candidates/{$cand->id}",
            "/admin/candidates/{$cand->id}/edit", '/admin/candidates/create', '/admin/competencies', '/admin/competencies/create',
            '/admin/groups', '/admin/groups/create', '/admin/ccp_weights', "/admin/exams/{$exam->id}/ccp-weights",
            '/admin/scores', "/admin/exam_sessions/{$s->id}/scores", '/admin/pv', '/admin/results',
            '/admin/audit', '/admin/users', '/admin/roles', '/admin/candidate_documents', '/admin/candidate_documents/create',
            "/admin/centres/{$s->centre_id}/candidates", "/admin/centres/{$s->centre_id}/candidates/import", '/profile',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_role_dashboards_render(): void
    {
        $centre = Centre::factory()->create(['region' => 'Dakar']);
        foreach (['centre-admin' => 'centre', 'jury' => 'jury', 'regional-admin' => 'region', 'ministere' => 'ministere', 'etudiant' => 'student'] as $role => $page) {
            $this->actingAs($this->userWithRole($role, $centre))->get("/admin/dashboard/$page")->assertOk();
        }
    }

    public function test_candidate_export_downloads_xlsx(): void
    {
        ['session' => $s] = $this->sessionWithCandidate();

        $this->actingAs($this->userWithRole('super-admin'))
            ->get("/admin/centres/{$s->centre_id}/candidates/export")
            ->assertOk()
            ->assertDownload();
    }

    public function test_session_documents_are_private_and_type_checked(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $session = ExamSession::factory()->create();
        $admin = $this->userWithRole('centre-admin', Centre::find($session->centre_id));

        $this->actingAs($admin)->post("/admin/exam_sessions/{$session->id}/documents", [
            'title' => 'Script', 'file' => UploadedFile::fake()->create('shell.php', 1, 'application/x-php'),
        ])->assertSessionHasErrors('file');

        $this->actingAs($admin)->post("/admin/exam_sessions/{$session->id}/documents", [
            'title' => 'Convocation', 'file' => UploadedFile::fake()->create('convocation.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $doc = SessionDocument::first();
        Storage::disk('local')->assertExists($doc->file_path);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->actingAs($admin)->get("/admin/documents/{$doc->id}/download")->assertOk()->assertDownload('convocation.pdf');

        $outsider = $this->userWithRole('centre-admin', Centre::factory()->create());
        $this->actingAs($outsider)->get("/admin/documents/{$doc->id}/download")->assertForbidden();
    }

    public function test_centre_codes_are_unique_per_region(): void
    {
        $admin = $this->userWithRole('super-admin');

        foreach (['Centre A', 'Centre B'] as $name) {
            $this->actingAs($admin)->post('/admin/centres', ['name' => $name, 'region' => 'Dakar'])->assertRedirect();
        }
        $this->travel(2)->days();
        $this->actingAs($admin)->post('/admin/centres', ['name' => 'Centre C', 'region' => 'Dakar'])->assertRedirect();

        $this->assertSame(['DK-001', 'DK-002', 'DK-003'], Centre::orderBy('code')->pluck('code')->all());
    }

    public function test_candidate_gets_sequential_registration_number(): void
    {
        ['session' => $s] = $this->sessionWithCandidate();
        $admin = $this->userWithRole('centre-admin', Centre::find($s->centre_id));

        foreach (['Ndiaye', 'Fall'] as $name) {
            $this->actingAs($admin)->post('/admin/candidates', [
                'first_name' => 'Test', 'last_name' => $name,
                'centre_id' => $s->centre_id, 'exam_id' => $s->exam_id, 'exam_session_id' => $s->id,
            ])->assertSessionHasNoErrors();
        }

        $numbers = Candidate::whereIn('last_name', ['Ndiaye', 'Fall'])->orderBy('id')->pluck('registration_number');
        $this->assertStringEndsWith('-001', $numbers[0]);
        $this->assertStringEndsWith('-002', $numbers[1]);
    }
}
