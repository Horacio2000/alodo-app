<?php

namespace App\Services\Groups;

use App\Enums\GroupType;
use App\Enums\Role;
use App\Models\Group;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/** Création des groupes (F-03, F-24 en version simple). */
class GroupService
{
    /**
     * Crée le groupe ET l'adhésion de son créateur comme président, dans une
     * même transaction : soit les deux sont enregistrés, soit aucun.
     * Sans cela, une panne au mauvais moment laisserait un groupe sans président.
     *
     * @param  array{name: string, type: string, amount_fcfa: int, frequency: string, starts_on: string, mutuelle_id?: ?int}  $data
     */
    public function create(User $creator, array $data): Group
    {
        return DB::transaction(function () use ($creator, $data) {
            $type = GroupType::from($data['type']);

            $group = Group::create([
                'name' => $data['name'],
                'type' => $type,
                'amount_fcfa' => (int) $data['amount_fcfa'],
                'frequency' => $data['frequency'],
                'starts_on' => $data['starts_on'],
                'mutuelle_id' => $data['mutuelle_id'] ?? null,
                // Niveau 2 des règles : on copie les valeurs par défaut du modèle choisi.
                'rules' => $type->defaultRules(),
            ]);

            $group->memberships()->create([
                'user_id' => $creator->id,
                'role' => Role::President,
                'shares' => 1,
            ]);

            AuditLogger::record('group.created', $creator, $group->id, ['name' => $group->name, 'type' => $type->value]);

            if ($group->mutuelle_id) {
                AuditLogger::record('mutuelle.group_attached', $creator, $group->id, ['mutuelle_id' => $group->mutuelle_id]);
            }

            return $group;
        });
    }
}
