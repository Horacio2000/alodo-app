<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Profil : nom et photo (F-27). */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_modifier_son_nom_et_sa_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['name' => 'Afi']);

        $this->actingAs($user)
            ->put('/profil', [
                'name' => 'Afi Dossou',
                'photo' => UploadedFile::fake()->image('moi.jpg', 1200, 900),
            ])
            ->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertSame('Afi Dossou', $user->name);
        Storage::disk('public')->assertExists($user->photo_path);

        // La photo est convertie en WebP 256 x 256, de 30 Ko au plus (specs 4.4).
        $bytes = Storage::disk('public')->get($user->photo_path);
        $this->assertStringEndsWith('.webp', $user->photo_path);
        $this->assertLessThanOrEqual(30 * 1024, strlen($bytes));
        [$width, $height] = getimagesizefromstring($bytes);
        $this->assertSame([256, 256], [$width, $height]);
    }

    public function test_la_nouvelle_photo_remplace_l_ancienne(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->put('/profil', ['name' => $user->name, 'photo' => UploadedFile::fake()->image('a.png', 400, 400)]);
        $old = $user->fresh()->photo_path;

        $this->actingAs($user)->put('/profil', ['name' => $user->name, 'photo' => UploadedFile::fake()->image('b.png', 400, 400)]);

        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($user->fresh()->photo_path);
    }

    public function test_un_fichier_qui_n_est_pas_une_image_est_refuse(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put('/profil', ['name' => $user->name, 'photo' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('photo');
    }
}
