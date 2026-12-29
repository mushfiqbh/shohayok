<?php

namespace App\Notifications;

use App\Models\VolunteerProfile;
use Illuminate\Notifications\Notification;

class VolunteerApplicationSubmitted extends Notification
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
        return [
            'title' => 'New volunteer application',
            'body' => $this->profile->user->name.' from '.$this->profile->district,
            'url' => route('admin.volunteers.index'),
        ];
    }
}
