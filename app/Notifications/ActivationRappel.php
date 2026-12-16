<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** One reminder, 24 to 72 h after a self sign-up that has not created a quote or an invoice yet (2026-12-17). */
class ActivationRappel extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Votre premier devis sur Stokito, en 1 minute'))
            ->greeting(__('Bonjour :name,', ['name' => $notifiable->first_name ?: $notifiable->name]))
            ->line(__('Votre espace Stokito est prêt, mais vous n’avez pas encore créé de devis.'))
            ->line(__('Le plus rapide : ouvrez votre tableau de bord et cliquez sur « Voir un exemple en 1 clic ». Stokito prépare un client, des produits et un devis : vous voyez le PDF tout de suite, puis vous le transformez en facture d’un clic. Les exemples se suppriment en un clic aussi.'))
            ->action(__('Ouvrir mon espace'), route('dashboard'))
            ->line(__('Une question ou un blocage ? Répondez simplement à cet email, nous lisons chaque message.'))
            ->salutation(__('L’équipe Stokito'));
    }
}
