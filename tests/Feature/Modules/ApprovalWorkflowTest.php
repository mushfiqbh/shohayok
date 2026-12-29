<?php

namespace Tests\Feature\Modules;

use App\Enums\ApprovalStatus;
use App\Models\DisasterReport;
use App\Models\Task;
use App\Models\User;
use App\Models\VolunteerProfile;
use App\Notifications\ReportReviewed;
use App\Notifications\TaskAssigned;
use App\Notifications\VolunteerApplicationReviewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_report_is_hidden_from_other_users(): void
    {
        $owner = User::factory()->create();
        $report = DisasterReport::factory()->pending()->for($owner, 'user')->create();

        $this->actingAs(User::factory()->create())->get("/reports/{$report->id}")->assertNotFound();
    }

    public function test_pending_report_is_visible_to_owner_and_admin(): void
    {
        $owner = User::factory()->create();
        $report = DisasterReport::factory()->pending()->for($owner, 'user')->create();

        $this->actingAs($owner)->get("/reports/{$report->id}")->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get("/reports/{$report->id}")->assertOk();
    }

    public function test_approved_report_is_visible_to_everyone(): void
    {
        $report = DisasterReport::factory()->create();

        $this->actingAs(User::factory()->create())->get("/reports/{$report->id}")->assertOk();
    }

    public function test_admin_approval_publishes_report_and_notifies_author(): void
    {
        Notification::fake();
        $author = User::factory()->create();
        $report = DisasterReport::factory()->pending()->for($author, 'user')->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch("/admin/reports/{$report->id}/approve")
            ->assertRedirect();

        $this->assertSame(ApprovalStatus::Approved, $report->refresh()->status);
        Notification::assertSentTo($author, ReportReviewed::class);
    }

    public function test_rejecting_a_report_requires_a_reason(): void
    {
        $admin = User::factory()->admin()->create();
        $report = DisasterReport::factory()->pending()->create();

        $this->actingAs($admin)
            ->patch("/admin/reports/{$report->id}/reject", ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($admin)
            ->patch("/admin/reports/{$report->id}/reject", ['rejection_reason' => 'Duplicate of an existing report.'])
            ->assertRedirect();

        $report->refresh();
        $this->assertSame(ApprovalStatus::Rejected, $report->status);
        $this->assertSame('Duplicate of an existing report.', $report->rejection_reason);
    }

    public function test_volunteer_application_is_pending_until_admin_approves(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($user)
            ->post('/volunteer/apply', [
                'skills' => ['first_aid', 'driving'],
                'availability' => 'weekends',
                'division' => 'Khulna',
                'district' => 'Khulna',
                'upazila' => 'Sonadanga',
                'motivation' => 'I want to help.',
            ])
            ->assertRedirect();

        $profile = VolunteerProfile::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(ApprovalStatus::Pending, $profile->status);

        $this->actingAs($admin)
            ->patch("/admin/volunteers/{$profile->id}/approve")
            ->assertRedirect();

        $this->assertSame('volunteer', $user->refresh()->role->value);
        Notification::assertSentTo($user, VolunteerApplicationReviewed::class);
    }

    public function test_tasks_cannot_be_assigned_to_pending_volunteers(): void
    {
        $pendingUser = User::factory()->create();
        VolunteerProfile::factory()->pending()->for($pendingUser, 'user')->create();
        $task = Task::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch("/admin/tasks/{$task->id}/assign", ['volunteer_id' => $pendingUser->id])
            ->assertSessionHasErrors();

        $this->assertNull($task->refresh()->volunteer_id);
    }

    public function test_assigned_volunteer_is_notified_and_can_update_status(): void
    {
        Notification::fake();
        $volunteer = User::factory()->volunteer()->create();
        VolunteerProfile::factory()->for($volunteer, 'user')->create(['status' => ApprovalStatus::Approved]);
        $task = Task::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch("/admin/tasks/{$task->id}/assign", ['volunteer_id' => $volunteer->id])
            ->assertRedirect();

        Notification::assertSentTo($volunteer, TaskAssigned::class);

        $this->actingAs($volunteer)
            ->patch("/volunteer/tasks/{$task->id}/status", ['status' => 'in_progress'])
            ->assertRedirect();

        $this->assertSame('in_progress', $task->refresh()->status->value);
    }

    public function test_volunteer_cannot_update_someone_elses_task(): void
    {
        $volunteer = User::factory()->volunteer()->create();
        $task = Task::factory()->create(['volunteer_id' => User::factory()->volunteer()]);

        $this->actingAs($volunteer)
            ->patch("/volunteer/tasks/{$task->id}/status", ['status' => 'done'])
            ->assertForbidden();
    }

    public function test_suspended_user_cannot_reach_dashboard(): void
    {
        $this->actingAs(User::factory()->suspended()->create())->get('/dashboard')->assertRedirect();
    }
}
