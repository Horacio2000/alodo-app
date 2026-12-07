<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Group;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Journal des actions du groupe (F-20) : qui a fait quoi, et quand. Réservé au président. */
class AuditLogController extends Controller
{
    public function index(Group $group): View
    {
        Gate::authorize('viewJournal', $group);

        return view('audit.index', [
            'group' => $group,
            // paginate(30) : 30 lignes par page, avec les liens « Précédent / Suivant ».
            'logs' => AuditLog::where('group_id', $group->id)->with('user')->latest('id')->paginate(30),
        ]);
    }
}
