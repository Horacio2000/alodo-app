<?php

namespace App\Services\WhatsApp;

/**
 * Contrat d'envoi d'un code de connexion par WhatsApp (lot 11).
 *
 * Comme SmsSender : une interface, plusieurs versions. En développement, LogWhatsAppSender écrit
 * le message dans les logs ; en production, CloudWhatsAppSender passe par l'API de Meta.
 *
 * Attention : ceci sert UNIQUEMENT aux codes de connexion envoyés par Alodo. Les reçus et rappels
 * restent des liens wa.me que le trésorier envoie lui-même depuis son téléphone (gratuit).
 */
interface WhatsAppSender
{
    /**
     * @param  string  $phone  numéro au format international, par exemple +2290197000000
     *
     * @throws WhatsAppUnavailable si le message n'a pas pu partir
     */
    public function sendLoginCode(string $phone, string $code): void;
}
