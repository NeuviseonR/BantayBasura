<?php

namespace App\Notifications;

use App\Models\AccountVerificationCase;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountVerificationStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly AccountVerificationCase $verificationCase,
        private readonly string $decision,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $caseNumber = 'VER-' . str_pad((string) $this->verificationCase->id, 5, '0', STR_PAD_LEFT);
        $message = (new MailMessage)
            ->subject('Bantay Basura account review update')
            ->greeting('Hello ' . ($notifiable->name ?: 'Bantay Basura user'))
            ->line('There is an update to your additional account review (' . $caseNumber . ').');

        if ($this->decision === 'verified') {
            $message->line('The review has been completed successfully.');
        } elseif ($this->decision === 'needs_information') {
            $message->line('We need additional information before the review can be completed.')
                ->line('Information requested: ' . $this->verificationCase->requested_information)
                ->line('Please sign in and submit the requested information on your Account Reviews page.')
                ->action('Open account reviews', route('user-account-verification'))
                ->line('Include reference ' . $caseNumber . ' if you contact support.');
        } else {
            $message->line('The review could not be completed successfully.')
                ->line('Review outcome: ' . $this->verificationCase->review_notes);
        }

        return $message
            ->line('This additional review does not change your resident account access or account role.')
            ->line('If you believe this update is incorrect, contact Bantay Basura support.');
    }
}
