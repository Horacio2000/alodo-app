<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Subscription;
use App\Rules\BeninPhone;
use App\Services\Subscriptions\SubscriptionService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** L'abonnement du groupe (F-21) : voir son offre, payer par Mobile Money. */
class SubscriptionController extends Controller
{
    public function __construct(private SubscriptionService $subscriptions) {}

    public function show(Request $request, Group $group): View
    {
        Gate::authorize('manageSubscription', $group);

        return view('subscriptions.show', [
            'group' => $group,
            'status' => $this->subscriptions->status($group),
            'price' => $this->subscriptions->monthlyPrice(),
            'durations' => config('alodo.subscription.durations'),
            'freeMax' => config('alodo.subscription.free_max_members'),
            'history' => $group->subscriptions()->where('status', Subscription::PAID)->latest('ends_on')->get(),
            'phone' => $request->user()->displayPhone(),
        ]);
    }

    public function store(Request $request, Group $group): RedirectResponse
    {
        Gate::authorize('manageSubscription', $group);

        $data = $request->validate([
            'months' => ['required', 'integer', Rule::in(config('alodo.subscription.durations'))],
            'phone' => ['required', 'string', new BeninPhone],
        ], [], ['months' => 'durée', 'phone' => 'numéro']);

        $url = $this->subscriptions->start($group, (int) $data['months'], Phone::normalize($data['phone']), $request->user());

        return redirect()->away($url);
    }

    /** Page de paiement simulé (développement uniquement : la classe SimulationGateway refuse la production). */
    public function simulate(Request $request, string $reference): View
    {
        abort_if(app()->isProduction(), 404);
        $subscription = Subscription::where('reference', $reference)->with('group')->firstOrFail();
        Gate::authorize('manageSubscription', $subscription->group);

        return view('subscriptions.simulate', ['subscription' => $subscription]);
    }

    /** Retour du paiement : on demande le vrai statut à l'agrégateur, puis on revient à la page d'abonnement. */
    public function confirm(Request $request, string $reference): RedirectResponse
    {
        abort_if(app()->isProduction(), 404);
        $subscription = Subscription::where('reference', $reference)->with('group')->firstOrFail();
        Gate::authorize('manageSubscription', $subscription->group);

        $subscription = $this->subscriptions->confirm($reference);

        return redirect()->route('subscription.show', $subscription->group)->with('status', match ($subscription->status) {
            Subscription::PAID => 'Paiement reçu. Abonnement actif jusqu\'au '.$subscription->ends_on->format('d/m/Y').'.',
            Subscription::FAILED => 'Le paiement a été refusé.',
            default => 'Paiement en attente de confirmation.',
        });
    }
}
