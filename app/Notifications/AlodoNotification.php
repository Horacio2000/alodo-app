<?php

namespace App\Notifications;

use App\Models\User;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Notifications\Notification;

/**
 * Base commune des notifications d'Alodo (lot 11) : un titre, un texte et un lien.
 * - « database » : elle s'affiche dans la cloche de l'app (gratuit) ;
 * - WebPushChannel : elle arrive aussi sur le téléphone, si la personne l'a accepté (gratuit).
 */
abstract class AlodoNotification extends Notification
{
    abstract public function title(): string;

    abstract public function body(): string;

    abstract public function url(): string;

    public function via(User $notifiable): array
    {
        return ['database', WebPushChannel::class];
    }

    /** Ce qui est rangé dans la table notifications (colonne data, en JSON). */
    public function toArray(User $notifiable): array
    {
        return ['title' => $this->title(), 'body' => $this->body(), 'url' => $this->url()];
    }

    /** Ce que le service worker reçoit et affiche (voir public/sw.js, événement « push »). */
    public function toWebPush(User $notifiable): array
    {
        return $this->toArray($notifiable);
    }
}
