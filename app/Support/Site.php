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
     * Les pages publiques : clé => [chemin, title (60 caractères max, marque à la fin), description (155 max), indexable].
     * Le chemin '' est l'accueil. Titres et descriptions : docs/seo.md, § 2.2. « indexable » = false : noindex, hors sitemap.
     */
    public const PAGES = [
        'accueil' => ['', 'Application de gestion de tontine au Bénin · Alodo', 'Cotisations, tours et retards calculés pour votre tontine, avec reçus WhatsApp et espace membre. L\'argent reste au groupe. Créez votre groupe gratuitement.', true],
        'tarifs' => ['tarifs', 'Tarif d\'une application de tontine : prix par groupe · Alodo', 'Un seul prix pour tout le groupe, pas par membre : gratuit jusqu\'à 15 membres actifs, puis 2 000 FCFA par mois. Créez votre groupe gratuitement.', true],
        'securite' => ['securite', 'Sécurité de votre tontine : l\'argent reste au groupe · Alodo', 'Alodo tient les comptes, jamais la caisse. Historique impossible à effacer, droits par rôle, données protégées. Lisez comment, puis créez votre groupe.', true],
        'faq' => ['faq', 'Questions sur la gestion de tontine en ligne · Alodo', 'Installation, argent, sécurité, abonnement : les réponses avant de commencer. Une autre question ? Écrivez-nous sur WhatsApp ou créez votre groupe.', true],
        'a-propos' => ['a-propos', 'À propos : l\'histoire d\'Alodo, née dans les tontines · Alodo', 'Des cahiers de tontine de Lokossa et Cotonou aux agences de Mutuelle : pourquoi Alodo existe, et ce que nous construisons avec les groupes.', true],
        'guides' => ['guides', 'Guides pas à pas pour gérer votre tontine · Alodo', 'Créer son groupe, ajouter les membres, noter une cotisation, tirer les tours, tenir la caisse sociale, travailler sans réseau : les guides pas à pas.', true],
        'contact' => ['contact', 'Contact : une question sur votre tontine ? · Alodo', 'Écrivez-nous sur WhatsApp ou laissez un message en une minute. Une personne de l\'équipe Alodo vous répond. Parlons de votre groupe.', true],
        'tontine-rotative' => ['tontine-rotative', 'Tontine rotative : ordre des tours et cotisations · Alodo', 'Fixez l\'ordre des tours, calculez le montant de chaque tour, suivez les retards et envoyez les reçus WhatsApp. Créez votre tontine rotative gratuitement.', true],
        'tontine-epargne' => ['tontine-epargne', 'Tontine d\'épargne : le total de chaque membre suivi · Alodo', 'Chaque membre épargne à son rythme, Alodo tient son total, ses reçus WhatsApp et ses retards. L\'argent reste au groupe. Créez votre tontine d\'épargne.', true],
        'association' => ['association-caisse-sociale', 'Association et caisse sociale : cotisations suivies · Alodo', 'Cotisations, amendes et caisse sociale (décès, mariage, naissance, maladie) suivies pour tout le bureau. L\'argent reste au groupe. Créez votre association.', true],
        'rejoindre' => ['rejoindre', 'Rejoindre le groupe de votre trésorier · Alodo', 'Votre trésorier vous invite sur Alodo. Voyez votre solde, vos reçus et la date de votre tour, sans mot de passe. Ouvrez le lien reçu sur WhatsApp.', false],
        'mentions-legales' => ['mentions-legales', 'Mentions légales · Alodo', 'Éditeur, directeur de la publication, hébergement et contact du site Alodo, l\'application de gestion de tontine au Bénin.', true],
        'confidentialite' => ['confidentialite', 'Confidentialité et données personnelles · Alodo', 'Quelles données Alodo garde, pourquoi, qui les voit et comment exercer vos droits. Une question ? Écrivez-nous depuis la page Contact.', true],
        'cgu' => ['cgu', 'Conditions générales d\'utilisation · Alodo', 'Ce que fait Alodo, pour qui, comment fonctionne l\'abonnement et qui est responsable de quoi. À lire avant de créer votre groupe.', true],
    ];

    /**
     * SEO : les pages déjà traduites en fon (relues par un locuteur natif). Tant qu'une page n'y est pas,
     * sa version /fon est en français : elle reste hors de Google (noindex, pas de hreflang fon, hors sitemap).
     */
    public const FON_TRANSLATED = [];

    /** Google peut-il afficher cette page, dans cette langue ? */
    public static function indexable(string $page, string $locale): bool
    {
        return (self::PAGES[$page][3] ?? false) && ($locale === 'fr' || in_array($page, self::FON_TRANSLATED, true));
    }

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
