<?php

namespace Database\Seeders;

use App\Enums\ApprovalStatus;
use App\Enums\Availability;
use App\Enums\BloodGroup;
use App\Enums\HospitalType;
use App\Enums\OfferStatus;
use App\Enums\ReliefCategory;
use App\Enums\ReportSeverity;
use App\Enums\RequestStatus;
use App\Enums\TaskStatus;
use App\Enums\Urgency;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\BloodRequest;
use App\Models\DisasterReport;
use App\Models\Donor;
use App\Models\Hospital;
use App\Models\ReliefNeed;
use App\Models\ReliefOffer;
use App\Models\Task;
use App\Models\User;
use App\Models\VolunteerProfile;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

/**
 * Demo data for presentations. Accounts (password for all: "password"):
 *   user@sahayak.test       general user
 *   volunteer@sahayak.test  approved volunteer
 *   admin@sahayak.test      administrator
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $admin = $this->account('admin@sahayak.test', 'Admin Rahman', UserRole::Admin, '01700000000', 'Dhaka', 'Dhaka');
        $user = $this->account('user@sahayak.test', 'Nusrat Jahan', UserRole::User, '01711000001', 'Dhaka', 'Dhaka');
        $volunteer = $this->account('volunteer@sahayak.test', 'Tanvir Hasan', UserRole::Volunteer, '01811000002', 'Khulna', 'Khulna');

        $this->seedHospitals();

        // Other citizens, so the lists look real.
        $people = collect([
            ['Rafiq Islam', 'Chattogram', 'Chattogram', 'O+'],
            ['Sadia Akter', 'Sylhet', 'Sylhet', 'B+'],
            ['Mahmud Hossain', 'Rajshahi', 'Rajshahi', 'A-'],
            ['Farzana Yasmin', 'Barishal', 'Barishal', 'AB+'],
            ['Imran Khan', 'Rangpur', 'Rangpur', 'O-'],
            ['Shirin Sultana', 'Dhaka', 'Dhaka', 'A+'],
        ])->map(fn (array $p, int $i) => $this->account(
            "citizen{$i}@sahayak.test",
            $p[0],
            UserRole::User,
            '0175500000'.($i + 1),
            'Dhaka',
            $p[1],
            $p[3],
        ));

        $this->seedReports($user, $people, $admin);
        $this->seedDonors($people, $user);
        $this->seedVolunteers($volunteer, $admin);
        $this->seedBloodRequests($people);
        $this->seedRelief($people);
    }

    private function account(string $email, string $name, UserRole $role, string $phone, string $division, string $district, ?string $blood = null): User
    {
        $user = User::query()->firstOrNew(['email' => $email]);

        $user->forceFill([
            'name' => $name,
            'password' => Hash::make('password'),
            'phone' => $phone,
            'blood_group' => $blood ?? BloodGroup::OPositive->value,
            'division' => $division,
            'district' => $district,
            'upazila' => null,
            'role' => $role,
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }

    private function seedHospitals(): void
    {
        // Government medical college hospitals with approximate coordinates.
        // Verify addresses and phone numbers before real use.
        $hospitals = [
            ['Dhaka Medical College Hospital', 'Dhaka', 'Dhaka', 23.7262, 90.3976, true],
            ['BSMMU (Shahbag)', 'Dhaka', 'Dhaka', 23.7389, 90.3951, true],
            ['Chattogram Medical College Hospital', 'Chattogram', 'Chattogram', 22.3525, 91.8236, true],
            ['Rajshahi Medical College Hospital', 'Rajshahi', 'Rajshahi', 24.3745, 88.6042, true],
            ['Khulna Medical College Hospital', 'Khulna', 'Khulna', 22.8150, 89.5560, true],
            ['Sylhet MAG Osmani Medical College Hospital', 'Sylhet', 'Sylhet', 24.9045, 91.8711, true],
            ['Sher-e-Bangla Medical College Hospital', 'Barishal', 'Barishal', 22.7010, 90.3535, true],
            ['Rangpur Medical College Hospital', 'Rangpur', 'Rangpur', 25.7466, 89.2519, true],
            ['Mymensingh Medical College Hospital', 'Mymensingh', 'Mymensingh', 24.7536, 90.4070, true],
        ];

        foreach ($hospitals as [$name, $district, $division, $lat, $lng, $emergency]) {
            Hospital::query()->updateOrCreate(['name' => $name], [
                'type' => HospitalType::Hospital,
                'division' => $division,
                'district' => $district,
                'address' => "{$district} city, Bangladesh",
                'latitude' => $lat,
                'longitude' => $lng,
                'has_emergency' => $emergency,
                'phone' => null,
            ]);
        }
    }

    /**
     * @param  Collection<int, User>  $people
     */
    private function seedReports(User $user, $people, User $admin): void
    {
        $samples = [
            ['Flash flood in low-lying villages', 'Water has risen above the first floor in several houses. Families are on the roof and need boats.', ReportSeverity::High, 'Sylhet', 'images/disaster/flood.svg', ApprovalStatus::Approved, 24.8949, 91.8687],
            ['Cyclone warning for coastal union', 'Strong winds and storm surge expected tonight. Shelter capacity is low.', ReportSeverity::High, 'Chattogram', 'images/disaster/cyclone.svg', ApprovalStatus::Approved, 22.3569, 91.7832],
            ['Fire in Kallyanpur slum', 'Around 40 huts burnt. Drinking water and clothing needed for the affected families.', ReportSeverity::Medium, 'Dhaka', 'images/disaster/fire.svg', ApprovalStatus::Approved, 23.7748, 90.3619],
            ['Landslide blocks hill road', 'Mud and boulders have blocked the road. One house partly buried; no casualties reported yet.', ReportSeverity::Medium, 'Rangamati', 'images/disaster/landslide.svg', ApprovalStatus::Approved, 22.7324, 92.2985],
            ['Waterlogging after heavy rain', 'Roads and market are underwater. Medicines are hard to reach.', ReportSeverity::Low, 'Khulna', 'images/disaster/flood.svg', ApprovalStatus::Approved, 22.8456, 89.5403],
            ['Unverified report: bridge collapse', 'Details unclear, photo may be from another event.', ReportSeverity::Medium, 'Mymensingh', null, ApprovalStatus::Pending, 24.7536, 90.4070],
            ['Storm damage to school roof', 'Roof of the primary school blown off. Children are safe.', ReportSeverity::Low, 'Barishal', null, ApprovalStatus::Pending, 22.7010, 90.3535],
            ['Flood warning, incorrect location', 'Reported from wrong district. Rejected after check.', ReportSeverity::Low, 'Rajshahi', null, ApprovalStatus::Rejected, 24.3745, 88.6042],
        ];

        foreach ($samples as [$title, $description, $severity, $district, $image, $status, $lat, $lng]) {
            $author = $status === ApprovalStatus::Pending ? $people->random() : $user;

            DisasterReport::query()->updateOrCreate(['title' => $title], [
                'user_id' => $author->id,
                'description' => $description,
                'severity' => $severity,
                'division' => $this->divisionOf($district),
                'district' => $district,
                'latitude' => $lat,
                'longitude' => $lng,
                'image_path' => $image,
                'status' => $status,
                'reviewed_by' => $status === ApprovalStatus::Pending ? null : $admin->id,
                'reviewed_at' => $status === ApprovalStatus::Pending ? null : now()->subDays(1),
                'rejection_reason' => $status === ApprovalStatus::Rejected ? 'Location did not match the photo.' : null,
            ]);
        }
    }

    /**
     * @param  Collection<int, User>  $people
     */
    private function seedDonors($people, User $user): void
    {
        Donor::query()->updateOrCreate(['user_id' => $user->id], [
            'name' => $user->name,
            'phone' => $user->phone,
            'blood_group' => BloodGroup::ABPositive,
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'latitude' => 23.8103,
            'longitude' => 90.4125,
            'last_donated_at' => null,
            'is_available' => true,
        ]);

        foreach ($people as $person) {
            Donor::query()->updateOrCreate(['user_id' => $person->id], [
                'name' => $person->name,
                'phone' => $person->phone,
                'blood_group' => $person->blood_group,
                'division' => $person->division,
                'district' => $person->district,
                'latitude' => null,
                'longitude' => null,
                'last_donated_at' => now()->subDays(150),
                'is_available' => true,
            ]);
        }
    }

    private function seedVolunteers(User $volunteer, User $admin): void
    {
        VolunteerProfile::query()->updateOrCreate(['user_id' => $volunteer->id], [
            'skills' => ['first_aid', 'driving', 'logistics'],
            'division' => 'Khulna',
            'district' => 'Khulna',
            'availability' => Availability::Anytime,
            'motivation' => 'I have served with the Red Crescent during two floods.',
            'status' => ApprovalStatus::Approved,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now()->subDays(3),
        ]);

        $applicant = $this->account('applicant@sahayak.test', 'Lamia Chowdhury', UserRole::User, '01911000003', 'Dhaka', 'Narayanganj');

        VolunteerProfile::query()->updateOrCreate(['user_id' => $applicant->id], [
            'skills' => ['cooking', 'communication'],
            'division' => 'Dhaka',
            'district' => 'Narayanganj',
            'availability' => Availability::Weekends,
            'motivation' => 'Free on weekends and can help with food distribution.',
            'status' => ApprovalStatus::Pending,
        ]);

        $task = Task::query()->updateOrCreate(['title' => 'Distribute water packets in Khulna Sadar'], [
            'description' => 'Deliver 200 water packets to families on the east bank.',
            'division' => 'Khulna',
            'district' => 'Khulna',
            'status' => TaskStatus::InProgress,
            'volunteer_id' => $volunteer->id,
            'created_by' => $admin->id,
            'due_date' => now()->addDays(2),
        ]);

        Task::query()->updateOrCreate(['title' => 'Medical camp support at Jashore'], [
            'description' => 'Help triage at the community health camp.',
            'division' => 'Khulna',
            'district' => 'Jashore',
            'status' => TaskStatus::Pending,
            'volunteer_id' => $volunteer->id,
            'created_by' => $admin->id,
            'due_date' => now()->addDays(5),
        ]);

        Task::query()->updateOrCreate(['title' => 'Shelter cleanup after storm'], [
            'description' => 'Clear debris from the primary school shelter.',
            'division' => 'Khulna',
            'district' => 'Khulna',
            'status' => TaskStatus::Done,
            'volunteer_id' => $volunteer->id,
            'created_by' => $admin->id,
            'due_date' => now()->subDays(1),
        ]);

        Task::query()->updateOrCreate(['title' => 'Register flood-affected families'], [
            'description' => 'Collect names and needs for the relief list.',
            'division' => 'Sylhet',
            'district' => 'Sylhet',
            'status' => TaskStatus::Pending,
            'volunteer_id' => null,
            'created_by' => $admin->id,
            'due_date' => now()->addDays(7),
        ]);

        unset($task);
    }

    /**
     * @param  Collection<int, User>  $people
     */
    private function seedBloodRequests($people): void
    {
        $requester = $people->first();

        BloodRequest::query()->updateOrCreate(['patient_name' => 'Karim Mia'], [
            'user_id' => $requester->id,
            'blood_group' => BloodGroup::ONegative,
            'units' => 2,
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'hospital' => 'Dhaka Medical College Hospital',
            'contact_phone' => '01700112233',
            'needed_by' => now()->addDays(1),
            'urgency' => Urgency::Urgent,
            'status' => RequestStatus::Open,
            'notes' => 'Accident victim, surgery scheduled tomorrow morning.',
        ]);

        BloodRequest::query()->updateOrCreate(['patient_name' => 'Ayesha Begum'], [
            'user_id' => $people->get(1)->id,
            'blood_group' => BloodGroup::BPositive,
            'units' => 1,
            'division' => 'Sylhet',
            'district' => 'Sylhet',
            'hospital' => 'Sylhet MAG Osmani Medical College Hospital',
            'contact_phone' => '01800112244',
            'needed_by' => now()->addDays(4),
            'urgency' => Urgency::Normal,
            'status' => RequestStatus::Open,
            'notes' => null,
        ]);

        BloodRequest::query()->updateOrCreate(['patient_name' => 'Abdul Majid'], [
            'user_id' => $people->get(2)->id,
            'blood_group' => BloodGroup::APositive,
            'units' => 3,
            'division' => 'Rajshahi',
            'district' => 'Rajshahi',
            'hospital' => 'Rajshahi Medical College Hospital',
            'contact_phone' => '01900112255',
            'needed_by' => now()->addDays(2),
            'urgency' => Urgency::Urgent,
            'status' => RequestStatus::Open,
            'notes' => null,
        ]);
    }

    /**
     * @param  Collection<int, User>  $people
     */
    private function seedRelief($people): void
    {
        ReliefOffer::query()->updateOrCreate(['title' => 'Dry food packs (2 weeks)'], [
            'user_id' => $people->first()->id,
            'category' => ReliefCategory::Food,
            'quantity' => '150 packs',
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'contact_phone' => '01755000001',
            'notes' => 'Pickup from Mirpur 10.',
            'status' => OfferStatus::Available,
        ]);

        ReliefOffer::query()->updateOrCreate(['title' => 'Bottled drinking water'], [
            'user_id' => $people->get(1)->id,
            'category' => ReliefCategory::Water,
            'quantity' => '500 litres',
            'division' => 'Sylhet',
            'district' => 'Sylhet',
            'contact_phone' => '01755000002',
            'notes' => null,
            'status' => OfferStatus::Available,
        ]);

        ReliefNeed::query()->updateOrCreate(['title' => 'Water and ORS for flood camp'], [
            'user_id' => $people->get(1)->id,
            'category' => ReliefCategory::Water,
            'quantity' => '300 litres',
            'division' => 'Sylhet',
            'district' => 'Sylhet',
            'urgency' => Urgency::Urgent,
            'contact_phone' => '01755000003',
            'notes' => 'About 120 people sheltering in the school.',
            'status' => RequestStatus::Open,
        ]);

        ReliefNeed::query()->updateOrCreate(['title' => 'Blankets for children'], [
            'user_id' => $people->get(3)->id,
            'category' => ReliefCategory::Clothing,
            'quantity' => '80 blankets',
            'division' => 'Barishal',
            'district' => 'Barishal',
            'urgency' => Urgency::Normal,
            'contact_phone' => '01755000004',
            'notes' => null,
            'status' => RequestStatus::Open,
        ]);
    }

    private function divisionOf(string $district): string
    {
        foreach (config('bd_locations.divisions') as $division => $districts) {
            if (in_array($district, $districts, true)) {
                return $division;
            }
        }

        return 'Dhaka';
    }
}
