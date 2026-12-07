<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrganizationInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Invitation $invitation) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $organization = $this->invitation->organization;
        $inviter = $this->invitation->inviter?->name ?? 'Someone';

        return (new MailMessage)
            ->subject("You're invited to join {$organization->name}")
            ->line("{$inviter} invited you to join {$organization->name} on ".config('app.name').'.')
            ->action('View invitation', route('invitations.show', $this->invitation->token))
            ->line('This invitation expires on '.$this->invitation->expires_at->toFormattedDayDateString().'.');
    }
}
