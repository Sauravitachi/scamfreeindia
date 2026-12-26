<?php

namespace App\Notifications;

use App\Models\Call;
use App\Utilities\Structure;
use Illuminate\Notifications\Notification;

class MissedCallNotification extends Notification
{
    public function __construct(public Call $call) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return Structure::notificationData(
            title: 'Missed '.$this->call->type.' call',
            message: "{$this->call->host->name} called you.",
            link: route('admin.chat')
        );
    }
}
