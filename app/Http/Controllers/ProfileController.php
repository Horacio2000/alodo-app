<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Services\Images\WebpImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Profil : nom et photo, affichés sur les Mutuelles et plus tard sur les reçus (F-27). */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request, WebpImage $images): RedirectResponse
    {
        $user = $request->user();
        $user->name = $request->validated('name');
        $user->email = $request->validated('email') ?: null;

        if ($request->hasFile('photo')) {
            $size = config('alodo.uploads.profile_photo');
            $bytes = $images->fromUpload($request->file('photo'), $size['width'], $size['height'], $size['max_kb']);

            // Nom de fichier aléatoire : impossible de deviner l'adresse des photos des autres.
            $path = 'photos/'.Str::random(32).'.webp';
            Storage::disk('public')->put($path, $bytes);

            if ($user->photo_path) {
                Storage::disk('public')->delete($user->photo_path);
            }
            $user->photo_path = $path;
        }

        $user->save();

        return redirect()->route('profile.edit')->with('status', 'Profil enregistré.');
    }
}
