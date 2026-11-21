<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class CacheMaintenanceController extends Controller
{
    public function index()
    {
        return view('admin.cache-maintenance');
    }

    public function update()
    {
        $lock = fopen(storage_path('framework/cache-maintenance.lock'), 'c');
        abort_unless($lock !== false, 503, 'Cache maintenance unavailable.');
        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            return back()->with('cache_error', 'আরেকটি cache update চলছে। একটু পরে চেষ্টা করুন।');
        }
        try {
            foreach (['optimize:clear', 'view:cache'] as $command) {
                if (Artisan::call($command) !== 0) {
                    throw new \RuntimeException('Cache command failed: '.$command);
                }
            }
            Log::info('Admin refreshed application caches', ['admin_id' => auth('admin')->id()]);
            return redirect()->route('admin.cache.index')->with('cache_success', 'optimize:clear এবং view:cache সফল হয়েছে।');
        } catch (\Throwable $exception) {
            report($exception);
            return redirect()->route('admin.cache.index')->with('cache_error', 'Cache update সম্পূর্ণ হয়নি। Server log পরীক্ষা করুন।');
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
