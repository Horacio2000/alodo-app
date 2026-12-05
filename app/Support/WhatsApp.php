<?php

namespace App\Support;

/**
 * Liens WhatsApp "wa.me" (specs, section 8) : la plateforme prépare le message,
 * le trésorier l'envoie depuis son propre téléphone. Aucun coût, aucune API.
 */
class WhatsApp
{
    /** Lien qui ouvre une conversation avec $phone (format +229...) et le texte déjà écrit. */
    public static function link(string $phone, string $text): string
    {
        // wa.me veut le numéro sans le "+" : 2290197000000
        return 'https://wa.me/'.ltrim($phone, '+').'?text='.rawurlencode($text);
    }

    /** Lien sans destinataire : WhatsApp demande à qui l'envoyer (un groupe, des contacts). */
    public static function share(string $text): string
    {
        return 'https://wa.me/?text='.rawurlencode($text);
    }
}
