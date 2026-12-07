<?php

namespace App\Notifications;

use App\Support\VerificationCode;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The sign-up confirmation code. Synchronous on purpose: there is no queue worker. */
class CodeStokito extends Notification
{
    public function __construct(public string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Votre code Stokito : :code', ['code' => $this->code]))
            ->greeting(__('Bonjour :name,', ['name' => $notifiable->first_name ?: $notifiable->name]))
            ->line(__('Voici votre code de confirmation :'))
            ->line('**'.$this->code.'**')
            ->line(__('Il est valable :m minutes. Si vous n’avez pas créé de compte, ignorez cet email.', ['m' => VerificationCode::MINUTES]))
            ->salutation(__('L’équipe Stokito'));
    }
}
