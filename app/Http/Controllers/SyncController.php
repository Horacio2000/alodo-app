<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\Group;
use App\Models\Operation;
use App\Services\Ledger\ContributionService;
use App\Services\Ledger\DuplicateDetector;
use App\Services\Ledger\MemberLedger;
use App\Support\PaymentDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Synchronisation des cotisations saisies hors ligne (specs section 7, NF-06).
 *
 * Le téléphone envoie sa file d'attente d'un coup. Pour chaque cotisation :
 * - client_uuid déjà reçu → on ne recrée rien (« deja_recu ») : renvoyer deux fois ne crée jamais de doublon ;
 * - sinon on l'enregistre avec le MÊME service que le formulaire en ligne (ContributionService) ;
 * - une cotisation refusée (membre désactivé, droits...) est signalée, les autres passent quand même.
 * La réponse donne la nouvelle situation de chaque membre concerné.
 */
class SyncController extends Controller
{
    public function store(Request $request, ContributionService $contributions, MemberLedger $ledger, DuplicateDetector $duplicates): JsonResponse
    {
        $request->validate(['operations' => ['required', 'array', 'max:200']]);

        $results = [];
        foreach ($request->input('operations') as $item) {
            $results[] = $this->syncOne(is_array($item) ? $item : [], $request, $contributions, $ledger, $duplicates);
        }

        return response()->json(['results' => $results]);
    }

    private function syncOne(array $item, Request $request, ContributionService $contributions, MemberLedger $ledger, DuplicateDetector $duplicates): array
    {
        $uuid = is_string($item['client_uuid'] ?? null) ? $item['client_uuid'] : null;

        $validator = Validator::make($item, [
            'client_uuid' => ['required', 'uuid'],
            'group_id' => ['required', 'integer'],
            'membership_id' => ['required', 'integer'],
            'amount_fcfa' => ['required', 'integer', 'min:1', 'max:100000000'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        if ($validator->fails()) {
            return ['client_uuid' => $uuid, 'status' => 'refuse', 'message' => $validator->errors()->first()];
        }

        if ($existing = Operation::firstWhere('client_uuid', $uuid)) {
            // F-6 : « déjà reçu » seulement si cette cotisation est dans un groupe où l'on encaisse.
            // Sinon on ne dit rien d'elle (ni son numéro, ni qu'elle existe).
            $existingGroup = Group::find($existing->group_id);
            if (! $existingGroup || $request->user()->cannot('recordOperations', $existingGroup)) {
                return ['client_uuid' => $uuid, 'status' => 'refuse', 'message' => 'Vous ne pouvez pas encaisser dans ce groupe.'];
            }

            return ['client_uuid' => $uuid, 'status' => 'deja_recu', 'operation_id' => $existing->id];
        }

        $group = Group::find($item['group_id']);
        if (! $group || $request->user()->cannot('recordOperations', $group)) {
            return ['client_uuid' => $uuid, 'status' => 'refuse', 'message' => 'Vous ne pouvez pas encaisser dans ce groupe.'];
        }
        if ($dateError = PaymentDate::error($group, $item['paid_on'])) { // QA-06
            return ['client_uuid' => $uuid, 'status' => 'refuse', 'message' => $dateError];
        }
        $membership = $group->memberships()->with('user')->find($item['membership_id']);
        if (! $membership) {
            return ['client_uuid' => $uuid, 'status' => 'refuse', 'message' => 'Ce membre ne fait pas partie du groupe.'];
        }

        try {
            $operation = $contributions->record(
                $membership,
                (int) $item['amount_fcfa'],
                PaymentMethod::from($item['method']),
                $item['paid_on'],
                $request->user(),
                $uuid,
            );
        } catch (InvalidArgumentException $e) {
            return ['client_uuid' => $uuid, 'status' => 'refuse', 'message' => $e->getMessage()];
        }

        return [
            'client_uuid' => $uuid,
            'status' => 'ok',
            'operation_id' => $operation->id,
            'member' => $membership->user->name,
            'summary' => $ledger->balance($membership->fresh())->summary(),
            'duplicate' => $duplicates->isProbableDuplicate($operation),
            'url' => route('members.show', [$group, $membership]),
        ];
    }
}
