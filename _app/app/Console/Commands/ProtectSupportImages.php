<?php

namespace App\Console\Commands;

use App\Services\SafeImageStorage;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProtectSupportImages extends Command
{
    protected $signature = 'uploads:protect-support';

    protected $description = 'Move legacy public support screenshots to private re-encoded storage';

    public function handle(SafeImageStorage $images): int
    {
        if (! app()->environment('testing') && ! app()->isDownForMaintenance()) {
            $this->error('Enable maintenance mode first.');

            return self::FAILURE;
        }
        $failed = 0;
        $moved = 0;
        DB::table('support_requests')->whereNotNull('image')->where('image', 'not like', 'support-private/%')->orderBy('id')->chunkById(100, function ($rows) use ($images, &$failed, &$moved) {
            foreach ($rows as $row) {
                $new = null;
                try {
                    $old = $row->image;
                    if (str_contains($old, '..') || ! Storage::disk('public')->exists($old)) {
                        throw new \RuntimeException('Source not found');
                    }
                    $file = new UploadedFile(Storage::disk('public')->path($old), basename($old), null, null, true);
                    $new = $images->store($file, 'support-private', 'local');
                    if (DB::table('support_requests')->where('id', $row->id)->where('image', $old)->update(['image' => $new]) !== 1) {
                        throw new \RuntimeException('Ticket changed');
                    }
                    if (! DB::table('support_requests')->where('image', $old)->exists()) {
                        $images->delete($old);
                    }$moved++;
                } catch (\Throwable $e) {
                    $images->delete($new, 'local');
                    $failed++;
                    $this->error('Could not migrate screenshot for ticket #'.$row->id);
                }
            }
        });
        $this->info("Moved $moved; failed $failed");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
