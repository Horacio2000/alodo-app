<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * QA-02 : contraste des textes (WCAG 2.1 AA : au moins 4,5 pour un texte normal).
 * Le test lit les vraies couleurs de resources/css/app.css et les classes des vues :
 * si quelqu'un remet un rouge trop clair ou un blanc trop transparent, il échoue.
 */
class ColorContrastTest extends TestCase
{
    private const MINIMUM = 4.5;

    private const ENCRE = '1E252C';

    private function token(string $name): string
    {
        preg_match('/--color-'.$name.':\s*#([0-9A-Fa-f]{6})/', File::get(resource_path('css/app.css')), $m);

        return $m[1] ?? $this->fail("couleur --color-{$name} introuvable");
    }

    public function test_texte_blanc_sur_le_rouge_des_boutons(): void
    {
        // Avant : #D94535, contraste 4,33. Maintenant #CC3D2E, contraste 4,91.
        $this->assertGreaterThanOrEqual(self::MINIMUM, $this->ratio('FFFFFF', $this->token('rouge')));
    }

    public function test_les_couleurs_de_texte_sur_fond_blanc_et_brume(): void
    {
        foreach (['rouge', 'rouge-texte', 'encre', 'encre-doux', 'vert'] as $name) {
            foreach (['FFFFFF', $this->token('brume')] as $background) {
                $this->assertGreaterThanOrEqual(self::MINIMUM, $this->ratio($this->token($name), $background), "{$name} sur #{$background}");
            }
        }
        $this->assertGreaterThanOrEqual(self::MINIMUM, $this->ratio($this->token('rouge-texte'), $this->token('rouge-clair')), 'pastille « En retard »');
        $this->assertGreaterThanOrEqual(self::MINIMUM, $this->ratio($this->token('vert'), $this->token('vert-clair')), 'pastille « Payé »');
    }

    public function test_aucun_texte_blanc_transparent_sur_un_fond_rouge(): void
    {
        // Sur le rouge, même text-white/90 tombe à 3,8 : seul le blanc plein passe.
        foreach ($this->views() as $path => $html) {
            foreach ($this->blocksWithBackground($html, 'bg-rouge') as $block) {
                $this->assertDoesNotMatchRegularExpression('/text-white\/\d+/', $block, $path);
            }
        }
    }

    public function test_le_blanc_transparent_reste_lisible_sur_fond_sombre(): void
    {
        // Sur l'encre (#1E252C), text-white/45 donnait 4,28. À partir de /60 : 6,48.
        foreach ($this->views() as $path => $html) {
            preg_match_all('/text-white\/(\d+)/', $html, $m);
            foreach ($m[1] as $alpha) {
                $this->assertGreaterThanOrEqual(60, (int) $alpha, "text-white/{$alpha} dans {$path}");
                $this->assertGreaterThanOrEqual(self::MINIMUM, $this->ratio($this->mix('FFFFFF', self::ENCRE, $alpha / 100), self::ENCRE));
            }
        }
    }

    /** @return array<string, string> */
    private function views(): array
    {
        $views = [];
        foreach (File::allFiles(resource_path('views')) as $file) {
            $views[$file->getRelativePathname()] = $file->getContents();
        }

        return $views;
    }

    /** Le contenu des balises <section>/<div> dont le fond est $class (jusqu'à la fin de la balise). */
    private function blocksWithBackground(string $html, string $class): array
    {
        preg_match_all('/<(section|div|a|header)[^>]*class="[^"]*\b'.preg_quote($class, '/').'\b(?![-\/])[^"]*"[^>]*>(.*?)<\/\1>/s', $html, $m);

        return $m[2];
    }

    private function mix(string $front, string $back, float $alpha): string
    {
        $f = sscanf($front, '%02x%02x%02x');
        $b = sscanf($back, '%02x%02x%02x');

        return vsprintf('%02X%02X%02X', array_map(fn ($i) => (int) round($f[$i] * $alpha + $b[$i] * (1 - $alpha)), [0, 1, 2]));
    }

    /** Rapport de contraste WCAG entre deux couleurs hexadécimales. */
    private function ratio(string $a, string $b): float
    {
        $luminance = function (string $hex): float {
            $channels = array_map(function ($v) {
                $v /= 255;

                return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
            }, sscanf($hex, '%02x%02x%02x'));

            return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
        };
        [$hi, $lo] = [max($luminance($a), $luminance($b)), min($luminance($a), $luminance($b))];

        return round(($hi + 0.05) / ($lo + 0.05), 2);
    }
}
