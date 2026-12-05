<?php

namespace Tests\Unit;

use App\Support\Phone;
use Tests\TestCase;

/** Numéros béninois à 10 chiffres, stockés en +229 (specs, section 8). */
class PhoneTest extends TestCase
{
    public function test_les_ecritures_courantes_donnent_le_meme_numero(): void
    {
        foreach (['0197000000', '01 97 00 00 00', '+229 01 97 00 00 00', '+2290197000000'] as $input) {
            $this->assertSame('+2290197000000', Phone::normalize($input), $input);
        }
    }

    public function test_numeros_refuses(): void
    {
        $this->assertNull(Phone::normalize('97000000'), 'ancien format à 8 chiffres');
        $this->assertNull(Phone::normalize('+33612345678'), 'numéro français');
        $this->assertNull(Phone::normalize('bonjour'));
        $this->assertNull(Phone::normalize(''));
    }

    public function test_affichage_lisible(): void
    {
        $this->assertSame('01 97 00 00 00', Phone::display('+2290197000000'));
    }
}
