<?php

namespace App\Services\Mutuelles;

use App\Models\Group;
use App\Models\Mutuelle;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Images\WebpImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Logique métier des Mutuelles (F-26, RM-29 à RM-33).
 *
 * Le contrôleur vérifie QUI a le droit (avec MutuellePolicy) ; ce service fait le travail :
 * fichiers, adresse publique (slug), rattachement des groupes et journal des actions.
 */
class MutuelleService
{
    public function __construct(private WebpImage $images) {}

    /**
     * @param  array{name: string, description?: ?string, rules_text?: ?string}  $data
     */
    public function create(User $owner, array $data, ?UploadedFile $banner = null, ?UploadedFile $rulesPdf = null): Mutuelle
    {
        $mutuelle = $owner->mutuelles()->create([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
            'description' => $data['description'] ?? null,
            'rules_text' => $data['rules_text'] ?? null,
            'is_public' => (bool) ($data['is_public'] ?? false),
            'banner_path' => $banner ? $this->storeBanner($banner) : null,
            'rules_pdf_path' => $rulesPdf ? $this->storeRulesPdf($rulesPdf) : null,
        ]);

        AuditLogger::record('mutuelle.created', $owner, details: ['mutuelle_id' => $mutuelle->id, 'name' => $mutuelle->name]);

        return $mutuelle;
    }

    /**
     * Le slug (l'adresse publique) ne change PAS quand on renomme la Mutuelle :
     * le lien a peut-être déjà été partagé sur WhatsApp, il doit continuer à marcher.
     */
    public function update(Mutuelle $mutuelle, User $actor, array $data, ?UploadedFile $banner = null, ?UploadedFile $rulesPdf = null, bool $removeRulesPdf = false): Mutuelle
    {
        $before = $mutuelle->only(['name', 'description', 'rules_text', 'banner_path', 'rules_pdf_path', 'is_public']);

        $mutuelle->fill([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'rules_text' => $data['rules_text'] ?? null,
            'is_public' => (bool) ($data['is_public'] ?? false),
        ]);

        if ($banner) {
            $this->deletePublicFile($mutuelle->banner_path);
            $mutuelle->banner_path = $this->storeBanner($banner);
        }

        if ($rulesPdf || $removeRulesPdf) {
            if ($mutuelle->rules_pdf_path) {
                Storage::disk('local')->delete($mutuelle->rules_pdf_path);
            }
            $mutuelle->rules_pdf_path = $rulesPdf ? $this->storeRulesPdf($rulesPdf) : null;
        }

        $changed = array_keys($mutuelle->getDirty());
        $mutuelle->save();

        if ($changed !== []) {
            AuditLogger::record('mutuelle.updated', $actor, details: [
                'mutuelle_id' => $mutuelle->id,
                'changed' => $changed,
                'before' => array_intersect_key($before, array_flip($changed)),
            ]);
        }

        return $mutuelle;
    }

    /** @throws MutuelleHasGroups */
    public function delete(Mutuelle $mutuelle, User $actor): void
    {
        // RM-33 : on refuse tant que des groupes y sont rattachés.
        if ($mutuelle->groups()->exists()) {
            throw new MutuelleHasGroups;
        }

        $this->deletePublicFile($mutuelle->banner_path);
        if ($mutuelle->rules_pdf_path) {
            Storage::disk('local')->delete($mutuelle->rules_pdf_path);
        }

        AuditLogger::record('mutuelle.deleted', $actor, details: ['mutuelle_id' => $mutuelle->id, 'name' => $mutuelle->name]);

        $mutuelle->delete();
    }

    /**
     * Rattache un groupe à une Mutuelle, ou le détache si $mutuelle vaut null (RM-30).
     * Les droits ont déjà été vérifiés par GroupPolicy::changeMutuelle.
     */
    public function moveGroup(Group $group, ?Mutuelle $mutuelle, User $actor): void
    {
        $previousId = $group->mutuelle_id;

        if ($previousId === $mutuelle?->id) {
            return; // rien à faire
        }

        DB::transaction(function () use ($group, $mutuelle, $actor, $previousId) {
            $group->update(['mutuelle_id' => $mutuelle?->id]);

            if ($previousId !== null) {
                AuditLogger::record('mutuelle.group_detached', $actor, $group->id, ['mutuelle_id' => $previousId]);
            }
            if ($mutuelle !== null) {
                AuditLogger::record('mutuelle.group_attached', $actor, $group->id, ['mutuelle_id' => $mutuelle->id]);
            }
        });
    }

    /**
     * "Tontines de Dantokpa" donne "tontines-de-dantokpa".
     * Si l'adresse est déjà prise, on ajoute -2, -3, etc.
     */
    public function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'mutuelle';
        $slug = $base;
        $n = 2;

        while (Mutuelle::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$n}";
            $n++;
        }

        return $slug;
    }

    private function storeBanner(UploadedFile $file): string
    {
        $size = config('alodo.uploads.banner');
        $bytes = $this->images->fromUpload($file, $size['width'], $size['height'], $size['max_kb']);
        $path = 'mutuelles/bannieres/'.Str::random(32).'.webp';
        Storage::disk('public')->put($path, $bytes);

        return $path;
    }

    /**
     * Le règlement PDF va sur le disque privé "local" (storage/app/private) :
     * on le sert par une route de téléchargement, jamais chargé d'office (specs 4.4).
     */
    private function storeRulesPdf(UploadedFile $file): string
    {
        return $file->storeAs('reglements', Str::random(32).'.pdf', 'local');
    }

    private function deletePublicFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
