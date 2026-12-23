{{-- Champs communs aux écrans "Nouvelle Mutuelle" et "Modifier la Mutuelle". --}}
<x-field name="name" label="Nom de la Mutuelle" :value="old('name', $mutuelle->name)" maxlength="120" required />

<div class="space-y-2">
    <label for="description" class="etiquette-champ">Description</label>
    <textarea id="description" name="description" rows="3" maxlength="2000"
              class="champ py-3">{{ old('description', $mutuelle->description) }}</textarea>
    <p class="text-sm text-encre-doux">Qui vous êtes, depuis quand vous gérez des tontines, où vous vous réunissez.</p>
</div>

{{-- SEO : le créateur décide si sa page publique peut apparaître sur Google. Privée par défaut. --}}
<div class="space-y-2 rounded-2xl border border-bordure p-4">
    <label class="flex min-h-12 items-start gap-3">
        <input type="checkbox" name="is_public" value="1" class="mt-1 size-5" aria-describedby="is_public_aide"
               @checked(old('is_public', $mutuelle->is_public))>
        <span class="font-semibold">Afficher la page de ma Mutuelle sur Google</span>
    </label>
    <p id="is_public_aide" class="text-sm text-encre-doux">
        Si vous cochez, toute personne qui cherche le nom de votre Mutuelle peut trouver sa page : nom, description, responsable, règlement et liste des groupes. Les montants collectés et les noms des membres ne sont jamais affichés.
        Sans cocher, la page reste ouverte avec son lien, pour les personnes à qui vous l'envoyez.
    </p>
</div>

<x-field name="banner" label="Bannière" type="file" accept="image/jpeg,image/png,image/webp"
         hint="Image large (format 3 x 1). Elle sera recadrée et allégée automatiquement." />
@if ($mutuelle->banner_path)
    <img src="{{ $mutuelle->bannerUrl() }}" alt="Bannière actuelle" class="w-full rounded-2xl">
@endif

<div class="space-y-2">
    <label for="rules_text" class="etiquette-champ">Règlement (texte)</label>
    <textarea id="rules_text" name="rules_text" rows="8"
              class="champ py-3">{{ old('rules_text', $mutuelle->rules_text) }}</textarea>
    <p class="text-sm text-encre-doux">À titre d'information : pour les calculs, ce sont les règles de chaque groupe qui comptent.</p>
</div>

<x-field name="rules_pdf" label="Règlement (PDF)" type="file" accept="application/pdf" hint="2 Mo au maximum." />
@if ($mutuelle->rules_pdf_path)
    <label class="flex min-h-12 items-center gap-2">
        <input type="checkbox" name="remove_rules_pdf" value="1" class="size-5">
        Retirer le PDF actuel
    </label>
@endif
