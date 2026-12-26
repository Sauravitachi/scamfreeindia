<?php

namespace App\Notifications;

use App\Models\Call;
use App\Utilities\Structure;
use Illuminate\Notifications\Notification;

class MeetingNotification extends Notification
{
    public function __construct(public Call $meeting, public bool $cancelled = false) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $time = $this->meeting->scheduled_at->copy()->setTimezone(config('calls.timezone'))->format('d M Y, h:i A');

        return Structure::notificationData(
            title: $this->cancelled ? 'Meeting cancelled' : 'New meeting',
            message: "{$this->meeting->title}, {$time}, arranged by {$this->meeting->host->name}",
            link: $this->cancelled ? route('admin.meetings.index') : route('admin.calls.room', $this->meeting)
        );
    }
}
