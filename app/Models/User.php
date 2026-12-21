<?php

namespace App\Models;

use App\Enums\Role;
use App\Support\Phone;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

/**
 * Une personne, identifiée par son numéro de téléphone (RM-17).
 * Elle se connecte avec son code PIN à 6 chiffres (lot 12), ou avec un code reçu par WhatsApp
 * ou e-mail (première connexion, PIN oublié). Il n'y a pas de mot de passe.
 */
#[Fillable(['name', 'phone', 'email', 'photo_path', 'phone_verified_at'])]
#[Hidden(['remember_token', 'pin_hash'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'phone_verified_at' => 'datetime',
            'is_admin' => 'boolean',
            'suspended_at' => 'datetime',
            'pin_set_at' => 'datetime',
            'pin_locked_until' => 'datetime',
            'mutuelle_hint_dismissed_at' => 'datetime',
        ];
    }

    /** Lot 12 : a-t-elle déjà choisi son code PIN ? */
    public function hasPin(): bool
    {
        return $this->pin_hash !== null;
    }

    /** Lot 11 : les appareils de cette personne qui acceptent les notifications push. */
    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    /** Les Mutuelles dont cette personne est responsable (RM-29 : plusieurs possibles). */
    public function mutuelles(): HasMany
    {
        return $this->hasMany(Mutuelle::class, 'owner_user_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'memberships')
            ->withPivot(['role', 'shares', 'active'])
            ->withTimestamps();
    }

    /** Le rôle de cette personne dans un groupe donné, ou null si elle n'y est pas (ou plus). */
    public function roleIn(Group $group): ?Role
    {
        // QA-09 : une page pose souvent la question 10 ou 15 fois (chaque @can, chaque bouton).
        // La réponse est gardée le temps de la requête HTTP ; Membership l'oublie dès qu'un rôle change.
        $roles = request()->attributes->get(self::ROLES_CACHE, []);
        $key = $this->id.':'.$group->id;

        if (! array_key_exists($key, $roles)) {
            $roles[$key] = $this->memberships()
                ->where('group_id', $group->id)
                ->where('active', true)
                ->first()?->role;
            request()->attributes->set(self::ROLES_CACHE, $roles);
        }

        return $roles[$key];
    }

    /** Nom de la petite mémoire des rôles, rangée dans la requête en cours. */
    public const ROLES_CACHE = 'alodo.roles';

    public function isPresidentOf(Group $group): bool
    {
        return $this->roleIn($group) === Role::President;
    }

    public function owns(Mutuelle $mutuelle): bool
    {
        return $mutuelle->owner_user_id === $this->id;
    }

    /** Adresse de la photo de profil, ou null s'il n'y en a pas (F-27). */
    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    /** Initiales affichées quand il n'y a pas de photo : "Afi Dossou" donne "AD". */
    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];

        return mb_strtoupper(collect($words)->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
    }

    /** Numéro lisible : +2290197000000 donne "01 97 00 00 00". */
    public function displayPhone(): string
    {
        return Phone::display($this->phone);
    }

    /**
     * Compte suspendu par l'administrateur de la plateforme (F-22) : la personne ne peut plus se connecter.
     * is_admin et suspended_at ne sont PAS dans #[Fillable] : un formulaire ne peut pas les changer par accident.
     */
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }
}
