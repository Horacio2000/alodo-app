<?php

namespace App\Support;

use App\Models\AuditLog;
use Carbon\Carbon;

/**
 * Traduit une ligne du journal des actions (F-20) en français lisible.
 * Le code enregistre des noms techniques stables ("penalty.cancelled") ;
 * l'écran affiche « Pénalité annulée ». Si un nom est inconnu, on l'affiche tel quel.
 */
class AuditLabel
{
    private const LABELS = [
        'group.created' => 'Groupe créé',
        'rules.updated' => 'Règles du groupe modifiées',
        'member.added' => 'Membre ajouté',
        'member.role_changed' => 'Rôle modifié',
        'member.shares_changed' => 'Nombre de mains modifié',
        'member.reactivated' => 'Membre réactivé',
        'member.deactivated' => 'Membre désactivé',
        'member.link_issued' => 'Lien personnel envoyé',
        'member.link_revoked' => 'Lien personnel désactivé',
        'turns.generated' => 'Ordre des tours tiré',
        'turns.swapped' => 'Tours échangés',
        'turn.paid_out' => 'Cagnotte versée',
        'operation.cotisation' => 'Cotisation enregistrée',
        'operation.annulation' => 'Cotisation annulée',
        'penalty.applied' => 'Pénalité automatique',
        'penalty.added' => 'Pénalité ajoutée',
        'penalty.cancelled' => 'Pénalité annulée',
        'social_fund.deposit' => 'Entrée caisse sociale',
        'social_fund.withdrawal' => 'Sortie caisse sociale',
        'social_fund.cancelled' => 'Mouvement de caisse annulé',
        'commission.updated' => 'Commission modifiée',
        'report.exported' => 'Bilan exporté',
        'subscription.paid' => 'Abonnement payé',
        'subscription.activated' => 'Abonnement activé par Alodo',
        'subscription.deactivated' => 'Abonnement désactivé par Alodo',
        // Lot 11, gardés pour lire l'historique : le SMS a été retiré au lot 12.
        'reminder.sms' => 'Rappel envoyé par SMS',
        'sms.pack_added' => 'Pack de SMS ajouté par Alodo',
        'pin.created' => 'Code PIN créé',
        'pin.changed' => 'Code PIN changé',
        'user.suspended' => 'Compte suspendu',
        'user.reactivated' => 'Compte réactivé',
        'mutuelle.group_attached' => 'Rattaché à une Mutuelle',
        'mutuelle.group_detached' => 'Détaché de sa Mutuelle',
    ];

    /** Le nom des clés de "details" qu'on montre, dans cet ordre. */
    private const DETAILS = [
        'tours' => 'Tours',
        'membres' => 'Membres',
        'amount_fcfa' => 'Montant',
        'retenue_fcfa' => 'Retenue pour retard',
        'penalite_fcfa' => 'Dont pénalités',
        'supplement_fcfa' => 'Dont supplément',
        'echeance' => 'Échéance',
        'motif' => 'Motif',
    ];

    public static function action(AuditLog $log): string
    {
        return self::LABELS[$log->action] ?? $log->action;
    }

    /** Résumé court des détails utiles : « Montant : 5 000 F · Motif : erreur de saisie ». */
    public static function details(AuditLog $log): string
    {
        $details = $log->details ?? [];
        $parts = [];
        foreach (self::DETAILS as $key => $label) {
            $value = $details[$key] ?? null;
            if ($value === null || $value === '' || $value === 0) {
                continue;
            }
            $parts[] = $label.' : '.match (true) {
                str_ends_with($key, '_fcfa') => Fcfa::format((int) $value),
                $key === 'echeance' => Carbon::parse($value)->format('d/m/Y'),
                default => $value,
            };
        }

        return implode(' · ', $parts);
    }
}
