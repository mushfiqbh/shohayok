<?php

namespace App\Notifications;

use App\Models\DisasterReport;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReportSubmitted extends Notification
{
    use Queueable;

    public function __construct(public DisasterReport $report) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'New disaster report needs review',
            'body' => "{$this->report->title} ({$this->report->district})",
            'url' => route('admin.reports.index'),
            'severity' => $this->report->severity->value,
        ];
    }
}
