<?php

namespace App\Notifications;

use App\Models\SyncRun;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SyncFailedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly SyncRun $syncRun) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $syncName = $this->syncRun->sync->name ?? 'Unknown Sync';
        $showUrl  = route('syncs.show', $this->syncRun->sync_id);

        return (new MailMessage)
            ->subject("Sync Failed: {$syncName}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your sync **{$syncName}** failed at " . ($this->syncRun->completed_at?->format('Y-m-d H:i:s') ?? 'unknown time') . ' UTC.')
            ->line('**Error:** ' . ($this->syncRun->error_message ?? 'Unknown error'))
            ->action('View Sync Details', $showUrl)
            ->line('Please review the sync logs for more information.');
    }
}
