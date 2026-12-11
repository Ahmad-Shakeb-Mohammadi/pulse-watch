<?php

namespace App\Notifications;

use App\Models\Monitor;
use App\Models\MonitorIncident;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MonitorRecoveredNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Monitor $monitor,
        public readonly MonitorIncident $incident,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $seconds = $this->incident->durationSeconds() ?? 0;
        $duration = now()->subSeconds($seconds)->diffForHumans(now(), true);

        return (new MailMessage)
            ->success()
            ->subject("Recovered: {$this->monitor->name}")
            ->greeting('Monitor recovered')
            ->line("**{$this->monitor->name}** is responding normally again.")
            ->line("URL: {$this->monitor->url}")
            ->line("Downtime: {$duration}")
            ->line("Resolved at: {$this->incident->resolved_at->toDayDateTimeString()} UTC")
            ->action('View dashboard', rtrim((string) config('app.url'), '/').'/monitors/'.$this->monitor->id);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'monitor.recovered',
            'monitor_id' => $this->monitor->id,
            'monitor_name' => $this->monitor->name,
            'incident_id' => $this->incident->id,
            'resolved_at' => $this->incident->resolved_at?->toIso8601String(),
            'duration_seconds' => $this->incident->durationSeconds(),
            'message' => "{$this->monitor->name} recovered.",
        ];
    }
}