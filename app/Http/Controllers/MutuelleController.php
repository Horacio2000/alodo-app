<?php

namespace App\Http\Controllers;

use App\Http\Requests\MutuelleRequest;
use App\Models\Mutuelle;
use App\Services\Mutuelles\MutuelleHasGroups;
use App\Services\Mutuelles\MutuelleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Gestion de ses Mutuelles par le responsable (F-26).
 * Contrôleur court : vérifier les droits, appeler le service, rediriger.
 */
class MutuelleController extends Controller
{
    public function __construct(private MutuelleService $service) {}

    public function create(): View
    {
        Gate::authorize('create', Mutuelle::class);

        return view('mutuelles.create', ['mutuelle' => new Mutuelle]);
    }

    public function store(MutuelleRequest $request): RedirectResponse
    {
        Gate::authorize('create', Mutuelle::class);

        $mutuelle = $this->service->create(
            $request->user(),
            $request->safe()->only(['name', 'description', 'rules_text']) + ['is_public' => $request->boolean('is_public')],
            $request->file('banner'),
            $request->file('rules_pdf'),
        );

        return redirect()->route('mutuelles.show', $mutuelle)->with('status', 'Mutuelle créée.');
    }

    public function show(Mutuelle $mutuelle): View
    {
        Gate::authorize('view', $mutuelle);

        return view('mutuelles.show', [
            'mutuelle' => $mutuelle->load('groups'),
            'publicUrl' => route('mutuelles.public', $mutuelle->slug),
        ]);
    }

    public function edit(Mutuelle $mutuelle): View
    {
        Gate::authorize('update', $mutuelle);

        return view('mutuelles.edit', ['mutuelle' => $mutuelle]);
    }

    public function update(MutuelleRequest $request, Mutuelle $mutuelle): RedirectResponse
    {
        Gate::authorize('update', $mutuelle);

        $this->service->update(
            $mutuelle,
            $request->user(),
            $request->safe()->only(['name', 'description', 'rules_text']) + ['is_public' => $request->boolean('is_public')],
            $request->file('banner'),
            $request->file('rules_pdf'),
            $request->boolean('remove_rules_pdf'),
        );

        return redirect()->route('mutuelles.show', $mutuelle)->with('status', 'Mutuelle enregistrée.');
    }

    public function destroy(Request $request, Mutuelle $mutuelle): RedirectResponse
    {
        Gate::authorize('delete', $mutuelle);

        try {
            $this->service->delete($mutuelle, $request->user());
        } catch (MutuelleHasGroups $e) {
            return back()->withErrors(['mutuelle' => $e->getMessage()]);
        }

        return redirect()->route('dashboard')->with('status', 'Mutuelle supprimée.');
    }
}
