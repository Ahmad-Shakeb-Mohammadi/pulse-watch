<?php

namespace App\Notifications;

use App\Models\Monitor;
use App\Models\MonitorIncident;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MonitorDownNotification extends Notification implements ShouldQueue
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
        return (new MailMessage)
            ->error()
            ->subject("Down: {$this->monitor->name}")
            ->greeting('Monitor is down')
            ->line("**{$this->monitor->name}** stopped responding as expected.")
            ->line("URL: {$this->monitor->url}")
            ->line("Detected at: {$this->incident->started_at->toDayDateTimeString()} UTC")
            ->line('Reason: '.($this->incident->cause ?? 'No response matched the expected status code.'))
            ->action('View dashboard', rtrim((string) config('app.url'), '/').'/monitors/'.$this->monitor->id)
            ->line('You will receive one more email when this monitor recovers.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'monitor.down',
            'monitor_id' => $this->monitor->id,
            'monitor_name' => $this->monitor->name,
            'incident_id' => $this->incident->id,
            'started_at' => $this->incident->started_at->toIso8601String(),
            'cause' => $this->incident->cause,
            'message' => "{$this->monitor->name} is down.",
        ];
    }
}