<?php

namespace App\Services\Images;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

/**
 * Transforme une image envoyée (JPEG, PNG, WebP) en petite image WebP
 * aux dimensions exactes demandées (specs, section 4.4 ; NF-03, NF-04).
 *
 * Pourquoi ? Une photo de téléphone pèse souvent 3 à 5 Mo. Sur un forfait 3G
 * au Bénin, c'est beaucoup trop. Une photo de profil de 256 x 256 en WebP
 * pèse moins de 30 Ko, pour un rendu identique à l'écran.
 *
 * On utilise GD, l'extension d'images fournie avec PHP : aucun paquet à installer.
 */
class WebpImage
{
    /**
     * Recadre au centre (comme "cover" en CSS), redimensionne, puis compresse
     * en baissant la qualité jusqu'à passer sous $maxKb.
     *
     * @return string le contenu binaire du fichier WebP
     */
    public function fromUpload(UploadedFile $file, int $width, int $height, int $maxKb): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($source === false) {
            throw new InvalidArgumentException('Image illisible.');
        }

        $srcW = imagesx($source);
        $srcH = imagesy($source);

        // Recadrage centré : on garde la plus grande zone qui a le bon rapport largeur/hauteur.
        $targetRatio = $width / $height;
        if ($srcW / $srcH > $targetRatio) {
            $cropH = $srcH;
            $cropW = (int) round($srcH * $targetRatio);
        } else {
            $cropW = $srcW;
            $cropH = (int) round($srcW / $targetRatio);
        }
        $cropX = intdiv($srcW - $cropW, 2);
        $cropY = intdiv($srcH - $cropH, 2);

        $canvas = imagecreatetruecolor($width, $height);
        // Fond blanc, au cas où l'image source a de la transparence.
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, $cropX, $cropY, $width, $height, $cropW, $cropH);

        // Compression progressive : 80 %, puis 70 %, ... jusqu'à respecter la limite de poids.
        $quality = 80;
        do {
            $bytes = $this->encode($canvas, $quality);
            $quality -= 10;
        } while (strlen($bytes) > $maxKb * 1024 && $quality >= 20);

        imagedestroy($source);
        imagedestroy($canvas);

        return $bytes;
    }

    private function encode(\GdImage $image, int $quality): string
    {
        ob_start();
        imagewebp($image, null, $quality);

        return (string) ob_get_clean();
    }
}
