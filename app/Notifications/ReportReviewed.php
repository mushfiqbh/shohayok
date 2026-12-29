<?php

namespace App\Notifications;

use App\Models\DisasterReport;
use Illuminate\Notifications\Notification;

class ReportReviewed extends Notification
{
    public function __construct(public DisasterReport $report) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $approved = $this->report->status->value === 'approved';

        return [
            'title' => $approved ? 'Your report was approved' : 'Your report was rejected',
            'body' => $approved
                ? "{$this->report->title} is now visible on the map."
                : "{$this->report->title}: ".($this->report->rejection_reason ?? 'Please review and resubmit.'),
            'url' => route('reports.show', $this->report),
        ];
    }
}
