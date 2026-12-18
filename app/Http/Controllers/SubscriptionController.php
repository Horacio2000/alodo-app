<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Subscription;
use App\Rules\BeninPhone;
use App\Services\Sms\SmsBudget;
use App\Services\Subscriptions\SubscriptionService;
use App\Support\Fcfa;
use App\Support\Phone;
use App\Support\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/** L'abonnement du groupe (F-21) : voir son offre, payer par Mobile Money. */
class SubscriptionController extends Controller
{
    public function __construct(private SubscriptionService $subscriptions) {}

    public function show(Request $request, Group $group, SmsBudget $sms): View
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
            // PAYMENT_GATEWAY=manuel : pas de paiement en ligne, l'administrateur active à la main.
            'onlinePayment' => $this->subscriptions->onlinePaymentEnabled(),
            // Lot 11 : quota SMS du groupe et packs. Un pack se commande sur WhatsApp, se paie en
            // Mobile Money, puis l'administrateur l'ajoute (comme l'abonnement manuel du lot 9).
            'sms' => $sms->summary($group),
            'packs' => collect(config('alodo.sms.groups.packs'))->map(fn (array $pack) => $pack + [
                'url' => Site::whatsapp("Bonjour Alodo, je voudrais le pack de {$pack['credits']} SMS ("
                    .Fcfa::format($pack['price_fcfa']).") pour le groupe « {$group->name} » (n° {$group->id})."),
            ]),
        ]);
    }

    public function store(Request $request, Group $group): RedirectResponse
    {
        Gate::authorize('manageSubscription', $group);

        $data = $request->validate([
            'months' => ['required', 'integer', Rule::in(config('alodo.subscription.durations'))],
            'phone' => ['required', 'string', new BeninPhone],
        ], [], ['months' => 'durée', 'phone' => 'numéro']);

        abort_unless($this->subscriptions->onlinePaymentEnabled(), 404);

        try {
            $url = $this->subscriptions->start($group, (int) $data['months'], Phone::normalize($data['phone']), $request->user());
        } catch (Throwable $e) {
            // FedaPay injoignable ou mal configuré : on garde la trace pour l'équipe, et un message simple pour le président.
            report($e);

            return back()->withInput()->withErrors(['months' => 'Le paiement en ligne est indisponible pour le moment. Réessayez plus tard.']);
        }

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

    /** Bouton « Simuler un paiement réussi » (développement uniquement). */
    public function confirm(Request $request, string $reference): RedirectResponse
    {
        abort_if(app()->isProduction(), 404);

        return $this->backFromPayment($reference);
    }

    /**
     * Retour depuis la page de FedaPay (callback_url). FedaPay ajoute ?id=…&status=… à l'adresse,
     * mais on n'utilise PAS ce status : n'importe qui pourrait taper « status=approved » dans la barre d'adresse.
     * On redemande le vrai statut à FedaPay.
     */
    public function return(Request $request, string $reference): RedirectResponse
    {
        return $this->backFromPayment($reference);
    }

    private function backFromPayment(string $reference): RedirectResponse
    {
        $subscription = Subscription::where('reference', $reference)->with('group')->firstOrFail();
        Gate::authorize('manageSubscription', $subscription->group);

        $subscription = $this->subscriptions->confirm($reference);

        return redirect()->route('subscription.show', $subscription->group)->with('status', match ($subscription->status) {
            Subscription::PAID => 'Paiement reçu. Abonnement actif jusqu\'au '.$subscription->ends_on->format('d/m/Y').'.',
            Subscription::FAILED => "Le paiement n'a pas abouti (refusé ou annulé). Vous pouvez réessayer.",
            default => 'Paiement en attente de confirmation.',
        });
    }
}
