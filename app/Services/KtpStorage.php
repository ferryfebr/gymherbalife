<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class KtpStorage
{
    public function store(UploadedFile $file): string
    {
        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw ValidationException::withMessages([
                'ktp_photo' => 'File KTP tidak dapat dibaca.',
            ]);
        }

        $image = @imagecreatefromstring($contents);

        if ($image === false) {
            throw ValidationException::withMessages([
                'ktp_photo' => 'File KTP bukan gambar yang valid.',
            ]);
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $maxSide = 1600;
        $scale = min(1, $maxSide / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagejpeg($canvas, null, 80);
        $jpeg = ob_get_clean();

        imagedestroy($image);
        imagedestroy($canvas);

        if ($jpeg === false || $jpeg === '') {
            throw ValidationException::withMessages([
                'ktp_photo' => 'File KTP gagal diproses.',
            ]);
        }

        $path = 'ktp/'.Str::uuid()->toString().'.jpg';

        if (! Storage::disk('local')->put($path, $jpeg)) {
            throw ValidationException::withMessages([
                'ktp_photo' => 'File KTP gagal disimpan.',
            ]);
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path === null || ! str_starts_with($path, 'ktp/')) {
            return;
        }

        Storage::disk('local')->delete($path);
    }
}
