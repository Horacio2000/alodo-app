<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Un message laissé sur la page Contact du site vitrine.
 */
class ContactMessage extends Model
{
    /** Les tranches proposées dans la liste « Combien de membres dans votre groupe ? ». */
    public const GROUP_SIZES = [
        'moins-15' => 'Moins de 15 membres',
        '16-60' => 'De 16 à 60 membres',
        'plus-60' => 'Plus de 60 membres',
        'pas-encore' => "Je n'ai pas encore de groupe",
    ];

    protected $fillable = ['name', 'phone', 'group_size', 'message', 'locale', 'handled_at'];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function groupSizeLabel(): string
    {
        return self::GROUP_SIZES[$this->group_size] ?? $this->group_size;
    }
}
