<?php

namespace App\Services;

use App\Models\Machine;
use App\Models\MachineImage;
use Exception;
use Illuminate\Http\UploadedFile;

/**
 * Optimiza y guarda la foto de una máquina.
 *
 * - Re-codifica SIEMPRE la imagen con GD: elimina EXIF (GPS, datos de la cámara) y cualquier
 *   contenido incrustado que no sea píxeles (un archivo disfrazado de imagen no sobrevive).
 * - Reduce a máx. 960 px de lado largo y la guarda en WebP calidad 78 (~30–80 KB).
 * - Corrige la orientación de fotos de celular (EXIF Orientation) antes de descartar el EXIF.
 * - Rechaza imágenes con demasiados píxeles antes de decodificarlas (protege la memoria).
 */
class MachineImageService
{
    public const MAX_SIDE = 960;
    public const QUALITY = 78;
    private const MAX_PIXELS = 40_000_000; // ~40 MP

    public function store(Machine $machine, UploadedFile $file): MachineImage
    {
        $path = $file->getRealPath();
        $info = @getimagesize($path);

        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new Exception('El archivo no es una imagen JPG, PNG o WebP válida.');
        }

        [$width, $height] = $info;

        if ($width * $height > self::MAX_PIXELS) {
            throw new Exception('La imagen tiene una resolución demasiado alta. Usa una foto de menos de 40 megapíxeles.');
        }

        $source = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
        };

        if (!$source) {
            throw new Exception('No se pudo leer la imagen.');
        }

        if ($info[2] === IMAGETYPE_JPEG) {
            $source = $this->applyExifOrientation($source, $path);
        }

        $optimized = $this->resize($source);
        imagedestroy($source);

        ob_start();
        imagewebp($optimized, null, self::QUALITY);
        $bytes = ob_get_clean();

        $finalWidth = imagesx($optimized);
        $finalHeight = imagesy($optimized);
        imagedestroy($optimized);

        return MachineImage::updateOrCreate(
            ['machine_id' => $machine->id],
            [
                'mime' => 'image/webp',
                'data' => base64_encode($bytes),
                'width' => $finalWidth,
                'height' => $finalHeight,
                'bytes' => strlen($bytes),
                'hash' => substr(hash('xxh3', $bytes), 0, 16),
            ]
        );
    }

    public function delete(Machine $machine): void
    {
        MachineImage::where('machine_id', $machine->id)->delete();
    }

    private function resize(\GdImage $source): \GdImage
    {
        $w = imagesx($source);
        $h = imagesy($source);
        $scale = min(1, self::MAX_SIDE / max($w, $h));
        $newW = max(1, (int) round($w * $scale));
        $newH = max(1, (int) round($h * $scale));

        $canvas = imagecreatetruecolor($newW, $newH);
        // Fondo blanco para PNG/WebP con transparencia (WebP final sin alfa = más liviano)
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newW, $newH, $w, $h);

        return $canvas;
    }

    private function applyExifOrientation(\GdImage $image, string $path): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $rotated = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };

        if ($rotated) {
            imagedestroy($image);
            return $rotated;
        }

        return $image;
    }
}
