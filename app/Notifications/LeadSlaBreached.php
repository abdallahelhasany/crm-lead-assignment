<?php

namespace App\Notifications;

use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeadSlaBreached extends Notification
{
    use Queueable;

    public function __construct(public readonly Lead $lead) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $owner = $this->lead->assignee?->name ?? 'nobody yet, the lead is back in the waiting queue';

        return (new MailMessage)
            ->subject('SLA breached: '.$this->lead->name.' now with '.$owner)
            ->greeting('First contact ran late on lead #'.$this->lead->getKey())
            ->line($this->lead->name.' was due for first contact by '.($this->lead->sla_due_at?->format('H:i') ?? 'the SLA deadline').'.')
            ->line('New owner: '.$owner.'.')
            ->line('Escalation level: '.$this->lead->escalation_level.'.')
            ->action('Open the lead', route('leads.show', $this->lead));
    }
}
