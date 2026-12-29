<?php

namespace App\Notifications;

use App\Models\BloodRequest;
use Illuminate\Notifications\Notification;

class BloodRequestPosted extends Notification
{
    public function __construct(public BloodRequest $request) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $urgent = $this->request->urgency->value === 'urgent';

        return [
            'title' => ($urgent ? 'URGENT: ' : '').$this->request->blood_group->value.' blood needed',
            'body' => "{$this->request->units} unit(s) at {$this->request->hospital}, {$this->request->district}",
            'url' => route('blood.requests.index'),
            'severity' => $urgent ? 'high' : 'medium',
        ];
    }
}
