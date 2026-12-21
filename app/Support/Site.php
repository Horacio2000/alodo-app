<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Petits outils du site vitrine, utilisés dans les vues Blade.
 *
 * Le site existe en français (/tarifs) et, plus tard, en fon (/fon/tarifs).
 * Les pages sont les mêmes : seule la langue change. Site::url() donne
 * l'adresse d'une page dans la langue de la page affichée.
 */
class Site
{
    /**
     * Les pages publiques : clé => [chemin, titre de l'onglet, description pour Google].
     * Le chemin '' est l'accueil.
     */
    public const PAGES = [
        'accueil' => ['', null, "Alodo calcule les cotisations, les tours et les pénalités de votre tontine. Reçus WhatsApp, espace membre, et l'argent reste dans la caisse du groupe. Gratuit jusqu'à 15 membres."],
        'tarifs' => ['tarifs', 'Tarifs', "Un prix pour tout le groupe, pas pour chaque membre. Gratuit jusqu'à 15 membres, puis à partir de 2 000 FCFA par mois."],
        'securite' => ['securite', 'Sécurité', 'Votre argent reste à votre groupe. Alodo tient les comptes, il ne tient jamais la caisse.'],
        'faq' => ['faq', 'Questions fréquentes', 'Toutes les réponses avant de créer votre groupe : installation, argent, sécurité, abonnement.'],
        'contact' => ['contact', 'Contact', 'Une question sur Alodo ? Une vraie personne vous répond sur WhatsApp.'],
        'tontine-rotative' => ['tontine-rotative', 'Tontine rotative', "Gérez l'ordre des tours sans dispute : cotisations, tours, retards et reçus WhatsApp."],
        'rejoindre' => ['rejoindre', 'Rejoindre un groupe', 'Votre trésorier vous invite sur Alodo : voyez votre solde, vos reçus et votre date de tour.'],
        'mentions-legales' => ['mentions-legales', 'Mentions légales', 'Mentions légales du site Alodo.'],
        'confidentialite' => ['confidentialite', 'Confidentialité', 'Comment Alodo protège vos données personnelles.'],
        'cgu' => ['cgu', "Conditions générales d'utilisation", "Conditions générales d'utilisation d'Alodo."],
    ];

    /** Langue de la page affichée : 'fr' ou 'fon'. */
    public static function locale(): string
    {
        return app()->getLocale() === 'fon' ? 'fon' : 'fr';
    }

    /** Adresse d'une page du site, dans la langue demandée (par défaut celle de la page affichée). */
    public static function url(string $page, ?string $locale = null, string $anchor = ''): string
    {
        $locale ??= self::locale();
        $path = self::PAGES[$page][0] ?? '';
        $prefix = $locale === 'fon' ? 'fon' : '';
        $url = url(trim($prefix.'/'.$path, '/'));

        return $anchor === '' ? $url : $url.'#'.$anchor;
    }

    /** Lien WhatsApp (wa.me) avec un message déjà écrit. Sans numéro configuré (SITE_WHATSAPP), la page Contact. */
    public static function hasWhatsapp(): bool
    {
        return (bool) config('alodo.site.whatsapp');
    }

    public static function whatsapp(?string $message = null): string
    {
        $number = config('alodo.site.whatsapp');
        // QA-19 : sans numéro, wa.me demandait « à qui écrire ? ». On renvoie plutôt vers la page Contact.
        if (! $number) {
            return self::url('contact');
        }
        $text = rawurlencode($message ?? config('alodo.site.whatsapp_message'));

        return 'https://wa.me/'.$number.'?text='.$text;
    }

    /** Places « membre fondateur » restantes, ou null si le nombre n'est pas connu (on n'affiche alors rien). */
    public static function founderPlacesLeft(): ?int
    {
        return config('alodo.site.founder_places_left');
    }

    /** Une icône SVG de resources/svg/site/, avec ses classes, prête à écrire dans la page. */
    public static function icon(string $name, string $class = 'size-5'): string
    {
        static $cache = [];

        if (! preg_match('/^[a-z0-9-]+$/', $name)) {
            throw new InvalidArgumentException("Nom d'icône invalide : {$name}");
        }

        $cache[$name] ??= trim(file_get_contents(resource_path("svg/site/{$name}.svg")));

        return preg_replace('/^<svg /', '<svg class="'.e($class).' shrink-0" aria-hidden="true" focusable="false" ', $cache[$name], 1);
    }
}
