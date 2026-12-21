<?php

namespace App\Support;

use App\Models\Group;
use Carbon\CarbonImmutable;

/**
 * QA-06 : la date d'un paiement (cotisation, versement, caisse sociale) doit tomber entre
 * le début du groupe et aujourd'hui. Avant, une faute de frappe (1926 au lieu de 2026) passait.
 * Un seul endroit pour la règle et ses messages, utilisé par tous les formulaires.
 */
final class PaymentDate
{
    /** Règles Laravel pour le champ de date. */
    public static function rules(Group $group): array
    {
        return ['required', 'date', 'after_or_equal:'.$group->starts_on->toDateString(), 'before_or_equal:today'];
    }

    /** Messages en français, pour le champ $field (par défaut paid_on). */
    public static function messages(Group $group, string $field = 'paid_on'): array
    {
        return [
            $field.'.after_or_equal' => self::tooEarly($group),
            $field.'.before_or_equal' => 'La date ne peut pas être dans le futur.',
        ];
    }

    public static function tooEarly(Group $group): string
    {
        return 'La date ne peut pas être avant le début du groupe ('.$group->starts_on->format('d/m/Y').').';
    }

    /** Pour la saisie hors ligne : null si la date convient, sinon le message d'erreur. */
    public static function error(Group $group, string $date): ?string
    {
        $day = CarbonImmutable::parse($date)->startOfDay();

        return match (true) {
            $day->lt($group->starts_on->startOfDay()) => self::tooEarly($group),
            $day->gt(today()) => 'La date ne peut pas être dans le futur.',
            default => null,
        };
    }
}
