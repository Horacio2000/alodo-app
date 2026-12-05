{{-- Champs communs aux écrans "Nouvelle Mutuelle" et "Modifier la Mutuelle". --}}
<x-field name="name" label="Nom de la Mutuelle" :value="old('name', $mutuelle->name)" maxlength="120" required />

<div class="space-y-1">
    <label for="description" class="block font-medium">Description</label>
    <textarea id="description" name="description" rows="3" maxlength="2000"
              class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2">{{ old('description', $mutuelle->description) }}</textarea>
    <p class="text-sm text-gray-600">Qui vous êtes, depuis quand vous gérez des tontines, où vous vous réunissez.</p>
</div>

<x-field name="banner" label="Bannière" type="file" accept="image/jpeg,image/png,image/webp"
         hint="Image large (format 3 x 1). Elle sera recadrée et allégée automatiquement." />
@if ($mutuelle->banner_path)
    <img src="{{ $mutuelle->bannerUrl() }}" alt="Bannière actuelle" class="w-full rounded-lg">
@endif

<div class="space-y-1">
    <label for="rules_text" class="block font-medium">Règlement (texte)</label>
    <textarea id="rules_text" name="rules_text" rows="8"
              class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2">{{ old('rules_text', $mutuelle->rules_text) }}</textarea>
    <p class="text-sm text-gray-600">À titre d'information : pour les calculs, ce sont les règles de chaque groupe qui comptent.</p>
</div>

<x-field name="rules_pdf" label="Règlement (PDF)" type="file" accept="application/pdf" hint="2 Mo au maximum." />
@if ($mutuelle->rules_pdf_path)
    <label class="flex min-h-12 items-center gap-2">
        <input type="checkbox" name="remove_rules_pdf" value="1" class="size-5">
        Retirer le PDF actuel
    </label>
@endif
