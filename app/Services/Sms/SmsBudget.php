<?php

namespace App\Services\Sms;

use App\Models\Group;
use App\Models\SmsCredit;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Le budget SMS (lot 11) : personne ne dépense un SMS sans qu'on l'ait compté AVANT.
 *
 * Deux porte-monnaie séparés :
 * 1. Les SMS de la plateforme (codes de connexion de secours) : payés par Alodo,
 *    limités par un plafond mensuel strict (SMS_PLATFORM_MONTHLY_CAP).
 * 2. Les SMS d'un groupe (rappels) : payés par le client.
 *    - offre gratuite : 0 SMS ;
 *    - groupe abonné : un quota inclus chaque mois, puis les packs achetés ;
 *    - dans tous les cas, un plafond par groupe et par mois.
 *
 * Chaque SMS est d'abord ENREGISTRÉ (sms_messages), puis envoyé. Dans une transaction avec un verrou :
 * deux trésoriers qui cliquent en même temps ne peuvent pas dépasser le plafond.
 */
class SmsBudget
{
    public function __construct(
        private SmsSender $sender,
        private SubscriptionService $subscriptions,
    ) {}

    // ---------- SMS de la plateforme (codes de connexion) ----------

    public function platformUsedThisMonth(): int
    {
        return SmsMessage::where('source', SmsMessage::SOURCE_PLATFORM)
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
    }

    public function platformAvailable(): bool
    {
        return $this->platformUsedThisMonth() < (int) config('alodo.sms.platform_monthly_cap');
    }

    /** @throws SmsUnavailable si le plafond mensuel d'Alodo est atteint */
    public function sendLoginCode(string $phone, string $message): void
    {
        // Il n'y a pas de ligne « plafond » à verrouiller : on prend un verrou de cache (quelques secondes)
        // pour que deux demandes simultanées ne comptent pas en même temps.
        Cache::lock('sms-plateforme', 10)->block(5, function () use ($phone) {
            if (! $this->platformAvailable()) {
                throw new SmsUnavailable('Les SMS sont indisponibles pour le moment. Choisissez WhatsApp ou l\'e-mail.');
            }

            SmsMessage::create([
                'phone' => $phone,
                'purpose' => SmsMessage::PURPOSE_LOGIN,
                'source' => SmsMessage::SOURCE_PLATFORM,
            ]);
        });

        $this->sender->send($phone, $message);
    }

    // ---------- SMS d'un groupe (rappels) ----------

    /** SMS inclus chaque mois : 0 sans abonnement en cours. */
    public function includedPerMonth(Group $group): int
    {
        return $this->subscriptions->current($group) !== null
            ? (int) config('alodo.sms.groups.included_per_month')
            : 0;
    }

    public function monthlyCap(): int
    {
        return (int) config('alodo.sms.groups.max_per_month');
    }

    private function usedThisMonth(Group $group, ?string $source = null): int
    {
        return SmsMessage::where('group_id', $group->id)
            ->where('created_at', '>=', now()->startOfMonth())
            ->when($source, fn ($q) => $q->where('source', $source))
            ->count();
    }

    /** Crédits de packs restants (les packs n'expirent pas). */
    public function packBalance(Group $group): int
    {
        $bought = (int) SmsCredit::where('group_id', $group->id)->sum('credits');
        $spent = SmsMessage::where('group_id', $group->id)->where('source', SmsMessage::SOURCE_PACK)->count();

        return max(0, $bought - $spent);
    }

    /**
     * Tout ce qu'il faut pour l'écran « SMS du groupe ».
     *
     * @return array{subscribed: bool, included: int, includedLeft: int, packLeft: int, usedThisMonth: int, cap: int, available: int}
     */
    public function summary(Group $group): array
    {
        $included = $this->includedPerMonth($group);
        $includedLeft = max(0, $included - $this->usedThisMonth($group, SmsMessage::SOURCE_INCLUDED));
        $packLeft = $this->packBalance($group);
        $used = $this->usedThisMonth($group);
        $subscribed = $this->subscriptions->current($group) !== null;

        // Ce qu'on peut encore envoyer ce mois-ci : les crédits, mais jamais plus que le plafond.
        $available = $subscribed ? min($includedLeft + $packLeft, max(0, $this->monthlyCap() - $used)) : 0;

        return [
            'subscribed' => $subscribed,
            'included' => $included,
            'includedLeft' => $includedLeft,
            'packLeft' => $packLeft,
            'usedThisMonth' => $used,
            'cap' => $this->monthlyCap(),
            'available' => $available,
        ];
    }

    /**
     * Envoie un SMS au nom d'un groupe : le quota inclus d'abord, puis les packs.
     *
     * @throws SmsUnavailable avec un message clair pour le trésorier
     */
    public function sendForGroup(Group $group, string $phone, string $message, User $actor): void
    {
        DB::transaction(function () use ($group, $phone, $actor) {
            // Verrou sur le groupe : les envois d'un même groupe passent un par un.
            Group::whereKey($group->id)->lockForUpdate()->first();

            $summary = $this->summary($group);

            if (! $summary['subscribed']) {
                throw new SmsUnavailable('Les SMS sont réservés aux groupes abonnés. Envoyez le rappel par WhatsApp : c\'est gratuit.');
            }
            if ($summary['usedThisMonth'] >= $summary['cap']) {
                throw new SmsUnavailable("Plafond de {$summary['cap']} SMS atteint ce mois-ci. Utilisez WhatsApp jusqu'au mois prochain.");
            }
            if ($summary['available'] < 1) {
                throw new SmsUnavailable('Plus de SMS disponibles ce mois-ci. Achetez un pack ou envoyez le rappel par WhatsApp.');
            }

            SmsMessage::create([
                'group_id' => $group->id,
                'sent_by' => $actor->id,
                'phone' => $phone,
                'purpose' => SmsMessage::PURPOSE_REMINDER,
                'source' => $summary['includedLeft'] > 0 ? SmsMessage::SOURCE_INCLUDED : SmsMessage::SOURCE_PACK,
            ]);
        });

        // Envoi APRÈS l'enregistrement : au pire, un SMS compté mais pas parti (jamais l'inverse).
        $this->sender->send($phone, $message);
    }

    /** L'administrateur ajoute un pack payé en Mobile Money (hors ligne, comme l'abonnement au lot 9). */
    public function addPack(Group $group, int $credits, int $amountFcfa, ?string $note, User $admin): SmsCredit
    {
        return SmsCredit::create([
            'group_id' => $group->id,
            'credits' => $credits,
            'amount_fcfa' => $amountFcfa,
            'reference' => 'SMS-'.Str::upper(Str::random(12)),
            'note' => $note,
            'created_by' => $admin->id,
        ]);
    }
}
