<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Mutuelle;
use App\Support\Phone;
use App\Support\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Site vitrine (lot 10) : les pages publiques d'Alodo.
 *
 * Une seule méthode affiche toutes les pages : la route donne la page (« tarifs ») et la langue
 * (« fr » ou « fon »), et la vue resources/views/site/tarifs.blade.php fait le reste.
 */
class SiteController extends Controller
{
    public function show(string $page, string $locale = 'fr'): View
    {
        app()->setLocale($locale);

        return view("site.{$page}");
    }

    /**
     * Formulaire « Ou laissez-nous un message » de la page Contact.
     * Le message est gardé en base ; l'équipe le lit dans /admin/messages et répond sur WhatsApp.
     */
    public function contact(Request $request, string $locale = 'fr'): RedirectResponse
    {
        // Piège à robots : ce champ est caché aux humains. S'il est rempli, c'est un robot :
        // on fait comme si tout allait bien, sans rien enregistrer.
        if (filled($request->input('site_web'))) {
            return redirect(Site::url('contact', $locale).'#formulaire')->with('contact_sent', true);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'group_size' => ['required', Rule::in(array_keys(ContactMessage::GROUP_SIZES))],
            'message' => ['required', 'string', 'max:2000'],
        ], [], [
            'name' => 'votre nom',
            'phone' => 'votre numéro WhatsApp',
            'group_size' => 'le nombre de membres',
            'message' => 'votre message',
        ]);

        $phone = Phone::normalize($data['phone']);
        if (! $phone) {
            return back()->withInput()->withErrors(['phone' => 'Ce numéro ne semble pas être un numéro béninois valide.']);
        }

        ContactMessage::create([...$data, 'phone' => $phone, 'locale' => $locale]);

        return redirect(Site::url('contact', $locale).'#formulaire')->with('contact_sent', true);
    }

    /**
     * robots.txt (QA-20) : généré par Laravel et non plus un fichier fixe, pour écrire l'adresse
     * complète du plan du site, qui change entre l'ordinateur et le serveur.
     */
    public function robots(): Response
    {
        return response(implode("\n", [
            'User-agent: *',
            // L'espace connecté n'a rien à faire dans Google (il demande de toute façon une connexion).
            'Disallow: /groupes',
            'Disallow: /tableau-de-bord',
            'Disallow: /a/',
            'Disallow: /admin',
            'Disallow: /profil',
            'Disallow: /notifications',
            '',
            'Sitemap: '.route('site.sitemap'),
            '',
        ]), 200)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap(): Response
    {
        // SEO : seulement les pages que Google peut afficher (Site::indexable) : pas de page fon encore
        // en français, pas de page d'invitation. <lastmod> = date de la dernière version du site déployée.
        $lastmod = date('Y-m-d', (int) (filemtime(resource_path('views/site')) ?: time()));
        $urls = collect(array_keys(Site::PAGES))
            ->flatMap(fn (string $page) => collect(['fr', 'fon'])
                ->filter(fn (string $locale) => Site::indexable($page, $locale))
                ->map(fn (string $locale) => Site::url($page, $locale)))
            ->map(fn (string $url) => '<url><loc>'.e($url).'</loc><lastmod>'.$lastmod.'</lastmod></url>')
            ->implode('');
        // Les pages de Mutuelle que leur créateur a rendues publiques (is_public), avec leur date de mise à jour.
        $urls .= Mutuelle::where('is_public', true)->orderBy('id')->get(['slug', 'updated_at'])
            ->map(fn (Mutuelle $m) => '<url><loc>'.e(route('mutuelles.public', $m)).'</loc><lastmod>'.$m->updated_at->format('Y-m-d').'</lastmod></url>')
            ->implode('');

        return response('<?xml version="1.0" encoding="UTF-8"?>'
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$urls.'</urlset>', 200)
            ->header('Content-Type', 'application/xml');
    }
}
