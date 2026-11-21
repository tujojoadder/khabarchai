<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SafeImageStorage
{
    public function store(UploadedFile $file, string $folder, string $disk = 'public'): string
    {
        if (! in_array($folder, ['food-listings', 'restaurants/logos', 'restaurants/covers', 'support-private', 'avatars'], true)) {
            throw new \InvalidArgumentException('Invalid upload directory');
        }
        $info = @getimagesize($file->getRealPath());
        if (! $file->isValid() || $file->getSize() > 5 * 1024 * 1024 || ! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] > 4000 || $info[1] > 4000 || $info[0] * $info[1] > 8000000) {
            throw ValidationException::withMessages(['image' => 'সর্বোচ্চ ৫MB JPG/PNG/WEBP ছবি দিন; ৪০০০ পিক্সেল ও ৮ মেগাপিক্সেলের মধ্যে রাখুন।']);
        }
        if (! extension_loaded('gd')) {
            throw ValidationException::withMessages(['image' => 'ছবি আপলোডের জন্য সার্ভারে PHP GD extension চালু করতে হবে।']);
        }
        $image = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if (! $image) {
            throw ValidationException::withMessages(['image' => 'ছবিটি পড়া যাচ্ছে না।']);
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);
        ob_start();
        $ok = imagepng($image, null, 6);
        $bytes = ob_get_clean();
        imagedestroy($image);
        if (! $ok) {
            throw new \RuntimeException('Image encoding failed');
        }
        $path = $folder.'/'.Str::uuid().'.png';
        if (! Storage::disk($disk)->put($path, $bytes)) {
            throw new \RuntimeException('Image storage failed');
        }

        return $path;
    }

    public function delete(?string $path, string $disk = 'public'): void
    {
        if ($path && ! str_contains($path, '..') && ! str_starts_with($path, '/') && ! str_contains($path, ':')) {
            Storage::disk($disk)->delete($path);
        }
    }
}
