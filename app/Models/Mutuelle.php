<?php

namespace App\Models;

use Database\Factories\MutuelleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * Mutuelle : vitrine d'un responsable qui regroupe ses groupes (F-26).
 * Elle ne détient ni fonds, ni solde, ni caisse (RM-31).
 */
#[Fillable(['owner_user_id', 'name', 'slug', 'description', 'banner_path', 'rules_text', 'rules_pdf_path', 'is_public'])]
class Mutuelle extends Model
{
    /** @use HasFactory<MutuelleFactory> */
    use HasFactory;

    /** is_public : la page /m/{slug} peut apparaître sur Google (choix du créateur, false par défaut). */
    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function groups(): HasMany
    {
        return $this->hasMany(Group::class);
    }

    public function bannerUrl(): ?string
    {
        return $this->banner_path ? Storage::disk('public')->url($this->banner_path) : null;
    }

    public function hasRules(): bool
    {
        return filled($this->rules_text) || filled($this->rules_pdf_path);
    }
}
