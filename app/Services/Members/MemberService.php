<?php

namespace App\Services\Members;

use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Gestion des membres d'un groupe (F-05, F-06) et de leur lien personnel. */
class MemberService
{
    /**
     * Ajoute une personne au groupe. Si ce numéro a déjà un compte Alodo (RM-17 : un compte
     * unique par numéro), on réutilise ce compte, sans changer le nom que la personne s'est donné.
     */
    public function add(Group $group, string $name, string $phone, int $shares, User $actor): Membership
    {
        return DB::transaction(function () use ($group, $name, $phone, $shares, $actor) {
            $user = User::firstOrCreate(['phone' => $phone], ['name' => $name]);

            if ($group->memberships()->where('user_id', $user->id)->exists()) {
                throw new MemberAlreadyInGroup;
            }

            $membership = $group->memberships()->create([
                'user_id' => $user->id,
                'role' => Role::Membre,
                'shares' => $shares,
                // QA-07 : arrivé après la première échéance, on retient sa date d'arrivée. Les échéances
                // d'avant sont « à rattraper », sans pénalité. Avant ou le jour même : membre depuis le début.
                'joined_on' => today()->greaterThan($group->starts_on) ? today() : null,
            ]);

            AuditLogger::record('member.added', $actor, $group->id, ['membership_id' => $membership->id, 'shares' => $shares]);

            return $membership;
        });
    }

    /** Changer le nombre de mains : seulement tant que les tours ne sont pas tirés (RM-05). */
    public function updateShares(Membership $membership, int $shares, User $actor): void
    {
        if ($membership->shares === $shares) {
            return;
        }
        if ($membership->group->currentCycle() !== null) {
            throw new DomainException('Les tours sont déjà tirés : le nombre de mains ne peut plus changer pendant ce cycle.');
        }

        AuditLogger::record('member.shares_changed', $actor, $membership->group_id, [
            'membership_id' => $membership->id, 'old' => $membership->shares, 'new' => $shares,
        ]);
        $membership->update(['shares' => $shares]);
    }

    /** F-06 : le président attribue le rôle de trésorier ou de membre. */
    public function setRole(Membership $membership, Role $role, User $actor): void
    {
        if ($role === Role::President) {
            throw new DomainException('Le groupe a déjà un président.');
        }
        if ($membership->role === Role::President) {
            throw new DomainException('Le rôle du président ne se change pas ici.');
        }

        AuditLogger::record('member.role_changed', $actor, $membership->group_id, [
            'membership_id' => $membership->id, 'old' => $membership->role->value, 'new' => $role->value,
        ]);
        $membership->update(['role' => $role]);
    }

    /** Désactiver plutôt que supprimer : son historique de paiements doit rester (RM-04). */
    public function setActive(Membership $membership, bool $active, User $actor): void
    {
        if (! $active && $membership->role === Role::President) {
            throw new DomainException('Le président ne peut pas être désactivé.');
        }

        AuditLogger::record($active ? 'member.reactivated' : 'member.deactivated', $actor, $membership->group_id, [
            'membership_id' => $membership->id,
        ]);
        $membership->update([
            'active' => $active,
            // Un membre désactivé perd aussi son lien personnel.
            'access_token' => $active ? $membership->access_token : null,
        ]);
    }

    /**
     * Crée un NOUVEAU lien personnel (specs section 6 : jeton de 40 caractères, stocké haché).
     * On ne garde que l'empreinte du jeton : même avec la base de données, personne ne peut
     * reconstituer le lien. Conséquence : à chaque envoi on fabrique un nouveau lien,
     * et l'ancien cesse de marcher (c'est aussi comme ça qu'on "révoque" un lien).
     */
    public function issueAccessLink(Membership $membership, User $actor): string
    {
        $token = Str::random(40);
        $membership->update(['access_token' => self::hashToken($token)]);

        AuditLogger::record('member.link_issued', $actor, $membership->group_id, ['membership_id' => $membership->id]);

        return route('member-space.show', $token);
    }

    public function revokeAccessLink(Membership $membership, User $actor): void
    {
        $membership->update(['access_token' => null]);
        AuditLogger::record('member.link_revoked', $actor, $membership->group_id, ['membership_id' => $membership->id]);
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
