<?php

namespace App\Http\Controllers\Restaurant\Ajax;

use App\Http\Controllers\Controller;
use App\Http\Requests\Restaurant\UploadRestaurantImageRequest;
use App\Models\Restaurant;
use App\Services\SafeImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ProfileImageController extends Controller
{
    public function logo(UploadRestaurantImageRequest $request): JsonResponse
    {
        return $this->save($request, 'logo_url', 'restaurants/logos', 'Logo আপডেট হয়েছে।');
    }

    public function cover(UploadRestaurantImageRequest $request): JsonResponse
    {
        return $this->save($request, 'cover_url', 'restaurants/covers', 'Cover Photo আপডেট হয়েছে।');
    }

    private function save(UploadRestaurantImageRequest $request, string $field, string $folder, string $message): JsonResponse
    {
        $shop = $request->user('restaurant');
        $old = $shop->{$field};

        $path = app(SafeImageStorage::class)->store($request->file($field), $folder);
        try {
            $old = DB::transaction(function () use ($shop, $field, $path) {
                $locked = Restaurant::whereKey($shop->id)->lockForUpdate()->firstOrFail();
                $old = $locked->$field;
                $locked->update([$field => $path]);

                return $old;
            }, 3);
        } catch (\Throwable $e) {
            app(SafeImageStorage::class)->delete($path);
            throw $e;
        }

        // নতুনটা save হওয়ার পরেই পুরনো ফাইল delete
        if ($old) {
            app(SafeImageStorage::class)->delete($old);
        }

        return response()->json([
            'message' => $message,
            'url' => asset('storage/'.$path),
        ]);
    }
}
