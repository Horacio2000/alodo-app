<?php

namespace App\Http\Controllers;

use App\Models\Mutuelle;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Page publique d'une Mutuelle : /m/{slug} (RM-32).
 * Ouverte à tous, sans connexion : c'est le lien envoyé sur WhatsApp.
 * Elle n'affiche AUCUNE donnée financière ni AUCUN nom de membre.
 */
class PublicMutuelleController extends Controller
{
    public function show(Mutuelle $mutuelle): View
    {
        return view('mutuelles.public', [
            'mutuelle' => $mutuelle,
            'owner' => $mutuelle->owner,
            // On ne charge volontairement QUE les groupes, jamais leurs adhésions.
            'groups' => $mutuelle->groups()->orderBy('name')->get(),
        ]);
    }

    /** Le règlement PDF est servi en téléchargement, à la demande (specs 4.4). */
    public function rulesPdf(Mutuelle $mutuelle): StreamedResponse
    {
        abort_unless($mutuelle->rules_pdf_path && Storage::disk('local')->exists($mutuelle->rules_pdf_path), 404);

        return Storage::disk('local')->download($mutuelle->rules_pdf_path, "reglement-{$mutuelle->slug}.pdf");
    }
}
