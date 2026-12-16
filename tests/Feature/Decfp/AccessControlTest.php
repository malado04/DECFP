<?php

namespace Tests\Feature\Decfp;

use App\Models\Candidate;
use App\Models\Centre;
use App\Models\ExamSession;
use App\Models\User;

class AccessControlTest extends DecfpTestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/candidates')->assertRedirect('/login');
    }

    public function test_jury_cannot_create_a_super_admin(): void
    {
        $jury = $this->userWithRole('jury');

        $this->actingAs($jury)->post('/admin/users', [
            'first_name' => 'X', 'last_name' => 'Y', 'email' => 'evil@example.com',
            'password' => 'Secret-Passw0rd', 'password_confirmation' => 'Secret-Passw0rd',
            'role' => 'super-admin', 'status' => 'active',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'evil@example.com']);
    }

    public function test_super_admin_can_create_user_with_strong_password_only(): void
    {
        $admin = $this->userWithRole('super-admin');
        $payload = [
            'first_name' => 'Awa', 'last_name' => 'Diop', 'email' => 'awa@example.com',
            'role' => 'jury', 'status' => 'active',
        ];

        $this->actingAs($admin)->post('/admin/users', $payload + ['password' => 'abc123', 'password_confirmation' => 'abc123'])
            ->assertSessionHasErrors('password');

        $this->actingAs($admin)->post('/admin/users', $payload + ['password' => 'Secret-Passw0rd', 'password_confirmation' => 'Secret-Passw0rd'])
            ->assertRedirect('/admin/users');

        $this->assertTrue(User::where('email', 'awa@example.com')->first()->hasRole('jury'));
    }

    public function test_student_cannot_access_admin_pages(): void
    {
        $student = $this->userWithRole('etudiant');

        $this->actingAs($student)->get('/admin/candidates')->assertForbidden();
        $this->actingAs($student)->get('/admin/users')->assertForbidden();
        $this->actingAs($student)->post('/admin/scores', [])->assertForbidden();
        $this->actingAs($student)->get('/admin/dashboard/student')->assertOk();
    }

    public function test_centre_admin_only_sees_own_centre(): void
    {
        $own = ExamSession::factory()->create();
        $other = ExamSession::factory()->create();
        $mine = Candidate::factory()->create(['exam_session_id' => $own->id]);
        $theirs = Candidate::factory()->create(['exam_session_id' => $other->id]);

        $admin = $this->userWithRole('centre-admin', Centre::find($own->centre_id));

        $this->actingAs($admin)->get('/admin/candidates')
            ->assertOk()
            ->assertSee($mine->registration_number)
            ->assertDontSee($theirs->registration_number);

        $this->actingAs($admin)->get("/admin/candidates/{$theirs->id}/edit")->assertForbidden();
        $this->actingAs($admin)->delete("/admin/candidates/{$theirs->id}")->assertForbidden();
        $this->actingAs($admin)->get("/admin/centres/{$other->centre_id}/candidates/export")->assertForbidden();
        $this->actingAs($admin)->get("/admin/results/{$other->id}")->assertForbidden();

        $this->assertNotSoftDeleted($theirs);
    }

    public function test_centre_admin_cannot_create_candidate_in_another_centre(): void
    {
        $own = ExamSession::factory()->create();
        $other = ExamSession::factory()->create();
        $admin = $this->userWithRole('centre-admin', Centre::find($own->centre_id));

        $this->actingAs($admin)->post('/admin/candidates', [
            'first_name' => 'Moussa', 'last_name' => 'Sow',
            'centre_id' => $other->centre_id, 'exam_id' => $other->exam_id, 'exam_session_id' => $other->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('candidates', ['last_name' => 'Sow']);
    }

    public function test_regional_admin_sees_centres_of_its_region(): void
    {
        $dakar1 = Centre::factory()->create(['region' => 'Dakar']);
        $dakar2 = Centre::factory()->create(['region' => 'Dakar']);
        $thies = Centre::factory()->create(['region' => 'Thiès']);
        $regional = $this->userWithRole('regional-admin', $dakar1);

        $this->assertTrue($regional->canAccessCentre($dakar2->id));
        $this->assertFalse($regional->canAccessCentre($thies->id));
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = $this->userWithRole('jury');
        $user->update(['status' => 'inactive']);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertGuest();
    }

    public function test_login_redirects_to_role_dashboard(): void
    {
        $jury = $this->userWithRole('jury');

        $this->post('/login', ['email' => $jury->email, 'password' => 'password'])
            ->assertRedirect('/admin/dashboard/jury');
    }
}
