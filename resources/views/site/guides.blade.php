{{--
    Page Guides : des guides pas à pas, un par tâche courante.
    Règle : chaque bouton cité entre « » est écrit EXACTEMENT comme dans l'application.
    tests/Feature/GuidesTest.php vérifie que ces boutons existent toujours dans les vues :
    si un bouton est renommé, le test échoue et rappelle de mettre le guide à jour.
    Chaque guide a son ancre (/guides#caisse-sociale) : on peut l'envoyer directement sur WhatsApp.
--}}
@php
    use App\Support\Site;
    $b = fn (string $label) => '<strong class="font-semibold">« '.e($label).' »</strong>';
    $guides = [
        'creer-son-groupe' => ['Créer son groupe', 'En 5 étapes, depuis votre téléphone.', [
            'Sur ce site, touchez '.$b('Créer mon groupe gratuitement').'. Entrez votre nom et votre numéro de téléphone, puis touchez '.$b('Recevoir mon code').'.',
            "Entrez le code reçu sur WhatsApp (ou par e-mail, si vous avez donné votre adresse).",
            'Sur votre tableau de bord, touchez '.$b('+ Groupe').'.',
            "Donnez un nom au groupe et choisissez son modèle : tontine rotative, tontine d'épargne ou association. Indiquez la cotisation en FCFA, la fréquence (chaque jour, chaque semaine ou chaque mois) et la date de début.",
            'Touchez '.$b('Créer le groupe').'. Vous en êtes le président.',
        ], "Le modèle pré-remplit les règles (pénalité, délai de grâce, caisse sociale). Vous pouvez les changer à tout moment dans ".$b('Règles du groupe').", et chaque changement est inscrit au journal."],

        'ajouter-les-membres' => ['Ajouter les membres', 'Chaque membre reçoit son propre lien, sans mot de passe.', [
            'Dans votre groupe, touchez '.$b('+ Membre').'.',
            "Entrez son nom, son numéro de téléphone et son nombre de mains, puis touchez ".$b('Ajouter').'.',
            'Sur sa fiche, touchez '.$b('Envoyer sur WhatsApp').' : il reçoit son lien personnel.',
            "Avec ce lien, il voit son solde, ses reçus et la date de son tour.",
        ], "Un membre à 2 mains cotise 2 fois et reçoit 2 tours. Pour qu'une autre personne vous aide à noter les cotisations, ouvrez sa fiche et donnez-lui le rôle de trésorier. Alodo est gratuit jusqu'à 15 membres actifs."],

        'noter-une-cotisation' => ['Noter une cotisation', 'Et envoyer le reçu dans la foulée.', [
            'Dans votre groupe, touchez '.$b('Enregistrer une cotisation').'.',
            "Choisissez le membre, puis indiquez le montant reçu, le moyen de paiement et la date.",
            'Touchez '.$b('Valider').'.',
            'Sur le reçu, touchez '.$b('Envoyer le reçu sur WhatsApp').'.',
        ], "Paiement partiel ou avance : saisissez simplement le montant reçu, Alodo répartit tout seul. Pour les retardataires, le bouton ".$b('Rappels').' du groupe prépare un message WhatsApp pour chacun.'],

        'ordre-des-tours' => ['Fixer l\'ordre des tours', "Pour une tontine rotative.", [
            'Dans votre groupe, ouvrez '.$b('Tours').'.',
            'Touchez '.$b('Tirer au sort').' : Alodo mélange les mains au hasard. Ou placez les membres vous-même, puis touchez '.$b('Enregistrer cet ordre').'.',
            'Pour échanger deux tours, choisissez-les sous '.$b('Échanger deux tours').', écrivez le motif, puis touchez '.$b('Échanger').'. L\'échange reste dans l\'historique.',
            'Le jour du tour, touchez '.$b('Verser la cagnotte').' dans le groupe : Alodo calcule le montant à remettre.',
        ], "Tant que le cycle n'a pas commencé, vous pouvez encore refaire l'ordre. Tout le monde voit l'ordre des tours."],

        'caisse-sociale' => ['Tenir la caisse sociale', 'Pour aider un membre lors d\'un décès, d\'un mariage, d\'une naissance ou d\'une maladie.', [
            'Dans '.$b('Règles du groupe').', cochez '.$b('Activer la caisse sociale').' (elle est déjà activée pour une association), puis touchez '.$b('Enregistrer les règles').'.',
            'Ouvrez '.$b('Caisse sociale').'. Pour les contributions de la période, cochez les membres qui ont payé, puis touchez '.$b('Encaisser pour les membres cochés').'.',
            'Pour un don ou une autre entrée, remplissez le bloc Entrée, puis touchez '.$b('Enregistrer l\'entrée').'.',
            'Pour aider un membre, remplissez le bloc Sortie (bénéficiaire, motif, montant), puis touchez '.$b('Enregistrer la sortie').'.',
        ], "Le solde ne peut pas devenir négatif. Une erreur se corrige avec ".$b('Annuler').' dans la liste des mouvements : rien n\'est effacé, tout le groupe voit la correction.'],

        'sans-connexion' => ['Noter une cotisation sans réseau', 'Au marché, au village, quand la connexion coupe.', [
            "Ouvrez Alodo au moins une fois avec du réseau sur ce téléphone. Pour le retrouver plus vite, ajoutez-le à l'écran d'accueil depuis le menu de votre navigateur.",
            'Sans réseau, Alodo affiche la page Hors ligne. Sous '.$b('Encaisser sans réseau').', choisissez le groupe et le membre, puis indiquez le montant, le moyen de paiement et la date.',
            'Touchez '.$b('Garder pour l\'envoi').'. La cotisation apparaît dans la liste '.$b('En attente d\'envoi').'.',
            'Quand le réseau revient, touchez '.$b('Ouvrir Alodo').' : les cotisations en attente sont envoyées.',
        ], "Le téléphone ne garde que les données de la personne connectée. Une cotisation déjà envoyée n'est jamais comptée deux fois."],
    ];
@endphp
<x-site.layout page="guides">

    <section class="bg-brume">
        <div class="site-conteneur flex flex-col gap-8 pb-14 pt-12 lg:pb-[72px] lg:pt-[88px]">
            <div class="flex flex-col gap-[18px]">
                <p class="etiquette text-rouge-texte">Guides</p>
                <h1 class="titre-xl max-w-[900px]">Gérer votre tontine, pas à pas.</h1>
                <p class="texte-l max-w-[720px] text-encre-doux">Six guides courts, avec les mêmes mots que sur votre écran. Envoyez le lien d'un guide à votre trésorier sur WhatsApp.</p>
            </div>
            <nav aria-label="Sommaire des guides">
                <ol class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($guides as $id => [$title, $intro])
                        <li>
                            <a href="#{{ $id }}" class="flex h-full items-center gap-3.5 rounded-[20px] bg-white p-5 hover:outline hover:outline-1 hover:outline-encre">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-rouge-clair font-semibold text-rouge-texte">{{ $loop->iteration }}</span>
                                <span class="font-semibold">{{ $title }}</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            </nav>
        </div>
    </section>

    <div class="site-conteneur site-section flex flex-col gap-14 lg:gap-20">
        @foreach ($guides as $id => [$title, $intro, $steps, $tip])
            <section id="{{ $id }}" class="grid scroll-mt-24 gap-6 lg:grid-cols-[300px_1fr] lg:gap-16">
                <div class="flex flex-col gap-2.5">
                    <p class="etiquette text-rouge-texte">Guide {{ $loop->iteration }}</p>
                    <h2 class="titre-l">{{ $title }}</h2>
                    <p class="text-encre-doux">{{ $intro }}</p>
                </div>
                <div class="flex flex-col gap-5">
                    <ol class="guide-etapes flex flex-col gap-4">
                        @foreach ($steps as $step)
                            <li class="flex gap-4">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-encre text-sm font-semibold text-white" aria-hidden="true">{{ $loop->iteration }}</span>
                                <p class="pt-1">{!! $step !!}</p>
                            </li>
                        @endforeach
                    </ol>
                    <p class="rounded-[20px] bg-sable p-5"><strong class="font-semibold">Bon à savoir.</strong> {!! $tip !!}</p>
                </div>
            </section>
        @endforeach

        <p class="text-encre-doux">Une question qui n'est pas ici ? Voyez <a href="{{ Site::url('faq') }}" class="lien">les questions fréquentes</a>, les pages <a href="{{ Site::url('tontine-rotative') }}" class="lien">tontine rotative</a>, <a href="{{ Site::url('tontine-epargne') }}" class="lien">tontine d'épargne</a> et <a href="{{ Site::url('association') }}" class="lien">association</a>, ou <a href="{{ Site::url('contact') }}" class="lien">écrivez-nous</a>.</p>
    </div>

    <x-site.appel-final />
</x-site.layout>
