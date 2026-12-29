<?php

namespace Tests\Feature\Modules;

use App\Enums\BloodGroup;
use App\Models\BloodRequest;
use App\Models\DisasterReport;
use App\Models\Donor;
use App\Models\Hospital;
use App\Models\ReliefOffer;
use App\Models\User;
use App\Notifications\BloodRequestPosted;
use App\Notifications\ReportSubmitted;
use App\Services\Sms\SmsGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommunityModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_with_photo_is_stored_pending_and_admins_are_notified(): void
    {
        Storage::fake('public');
        Notification::fake();
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($user)->post('/reports', [
            'title' => 'Water logging in Sylhet',
            'description' => 'Main road under knee-deep water since morning.',
            'severity' => 'high',
            'division' => 'Sylhet',
            'district' => 'Sylhet',
            'upazila' => 'Sylhet Sadar',
            'latitude' => 24.8949,
            'longitude' => 91.8687,
            'image' => UploadedFile::fake()->image('flood.jpg'),
        ])->assertRedirect();

        $report = DisasterReport::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('pending', $report->status->value);
        $this->assertNotNull($report->image_path);
        Storage::disk('public')->assertExists($report->image_path);
        Notification::assertSentTo($admin, ReportSubmitted::class);
    }

    public function test_report_requires_a_valid_severity_and_coordinates(): void
    {
        $this->actingAs(User::factory()->create())->post('/reports', [
            'title' => 'Test',
            'description' => 'Test report description',
            'severity' => 'extreme',
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'latitude' => 'abc',
            'longitude' => 'xyz',
        ])->assertSessionHasErrors(['severity', 'latitude', 'longitude']);
    }

    public function test_urgent_blood_request_notifies_matching_available_donors_and_sends_sms(): void
    {
        Notification::fake();
        $sms = $this->mock(SmsGateway::class);
        $sms->shouldReceive('send')->atLeast()->once();

        $matchingUser = User::factory()->create(['district' => 'Khulna']);
        Donor::factory()->for($matchingUser, 'user')->create([
            'blood_group' => BloodGroup::from('O-'),
            'district' => 'Khulna',
            'is_available' => true,
        ]);

        $otherUser = User::factory()->create(['district' => 'Dhaka']);
        Donor::factory()->for($otherUser, 'user')->create([
            'blood_group' => BloodGroup::from('O-'),
            'district' => 'Dhaka',
            'is_available' => true,
        ]);

        $requester = User::factory()->create();

        $this->actingAs($requester)->post('/blood/requests', [
            'patient_name' => 'Rahima',
            'blood_group' => 'O-',
            'units' => 2,
            'division' => 'Khulna',
            'district' => 'Khulna',
            'upazila' => 'Sonadanga',
            'hospital' => 'Khulna Medical College Hospital',
            'contact_phone' => '01711111111',
            'needed_by' => now()->addDay()->toDateString(),
            'urgency' => 'urgent',
        ])->assertRedirect();

        $this->assertSame(1, BloodRequest::count());
        Notification::assertSentTo($matchingUser->fresh(), BloodRequestPosted::class);
        Notification::assertNotSentTo($otherUser->fresh(), BloodRequestPosted::class);
    }

    public function test_donor_can_register_and_is_listed_with_filters(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/blood/donor', [
            'name' => 'Karim Uddin',
            'phone' => '01812345678',
            'blood_group' => 'B+',
            'division' => 'Chattogram',
            'district' => 'Chattogram',
            'upazila' => 'Pahartali',
            'last_donated_at' => null,
            'is_available' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('donors', ['user_id' => $user->id, 'blood_group' => 'B+']);

        $this->actingAs(User::factory()->create())
            ->get('/blood/donors?blood_group=B%2B&district=Chattogram')
            ->assertOk();
    }

    public function test_relief_offer_is_created_and_closed_by_owner(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/relief/offers', [
            'category' => 'water',
            'title' => 'Bottled water',
            'quantity' => '200 bottles',
            'division' => 'Sylhet',
            'district' => 'Sylhet',
            'upazila' => 'Beanibazar',
            'contact_phone' => '01711111111',
        ])->assertRedirect();

        $offer = ReliefOffer::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('available', $offer->status->value);

        $this->actingAs($user)->patch("/relief/offers/{$offer->id}/close")->assertRedirect();
        $this->assertSame('closed', $offer->refresh()->status->value);
    }

    public function test_hospitals_can_be_sorted_by_distance_from_a_location(): void
    {
        Hospital::factory()->create(['name' => 'Far Clinic', 'latitude' => 23.7, 'longitude' => 90.4]);
        Hospital::factory()->create(['name' => 'Near Hospital', 'latitude' => 22.8, 'longitude' => 89.55]);

        $this->actingAs(User::factory()->create())
            ->get('/health?lat=22.8&lng=89.55')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('health/Index')
                ->where('hospitals.0.name', 'Near Hospital'));
    }

    public function test_only_admins_can_add_hospitals(): void
    {
        $payload = [
            'name' => 'Test Hospital',
            'type' => 'hospital',
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'address' => 'Main road',
            'latitude' => 23.8,
            'longitude' => 90.4,
            'has_emergency' => true,
        ];

        $this->actingAs(User::factory()->create())->post('/admin/hospitals', $payload)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post('/admin/hospitals', $payload)->assertRedirect();
        $this->assertDatabaseHas('hospitals', ['name' => 'Test Hospital']);
    }

    public function test_notifications_can_be_marked_read(): void
    {
        $user = User::factory()->create();
        $user->notify(new BloodRequestPosted(BloodRequest::factory()->create()));
        $notification = $user->unreadNotifications()->firstOrFail();

        $this->actingAs($user)->patch("/notifications/{$notification->id}/read")->assertRedirect();
        $this->assertSame(0, $user->fresh()->unreadNotifications()->count());
    }

    public function test_admin_dashboard_renders_analytics(): void
    {
        DisasterReport::factory()->count(3)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('admin/Dashboard')->has('timeline.values', 14));
    }
}
