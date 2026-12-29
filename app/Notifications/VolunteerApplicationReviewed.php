<?php

namespace App\Notifications;

use App\Models\VolunteerProfile;
use Illuminate\Notifications\Notification;

class VolunteerApplicationReviewed extends Notification
{
    public function __construct(public VolunteerProfile $profile) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $approved = $this->profile->status->value === 'approved';

        return [
            'title' => $approved ? 'Volunteer application approved' : 'Volunteer application not approved',
            'body' => $approved
                ? 'Welcome to the team. Your volunteer dashboard is now active.'
                : ($this->profile->rejection_reason ?? 'You can apply again with more details.'),
            'url' => route('volunteer.apply'),
        ];
    }
}
