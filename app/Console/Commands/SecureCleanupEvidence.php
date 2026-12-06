<?php

namespace App\Console\Commands;

use App\Models\CleanupDriveEvidence;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class SecureCleanupEvidence extends Command
{
    protected $signature = 'cleanup-evidence:secure-existing';

    protected $description = 'Move existing public cleanup attendance photos to private storage.';

    public function handle(): int
    {
        $moved = 0;
        $alreadyPrivate = 0;
        $missing = 0;

        CleanupDriveEvidence::query()->orderBy('id')->chunkById(100, function ($items) use (&$moved, &$alreadyPrivate, &$missing) {
            foreach ($items as $item) {
                $path = $item->photo_path;

                if (Storage::disk('local')->exists($path)) {
                    if (Storage::disk('public')->exists($path)) {
                        Storage::disk('public')->delete($path);
                    }
                    $alreadyPrivate++;
                    continue;
                }

                if (!Storage::disk('public')->exists($path)) {
                    $missing++;
                    $this->warn("Missing evidence file for record #{$item->id}: {$path}");
                    continue;
                }

                $contents = Storage::disk('public')->get($path);
                if (!Storage::disk('local')->put($path, $contents)) {
                    $this->error("Could not move evidence for record #{$item->id}: {$path}");
                    continue;
                }

                Storage::disk('public')->delete($path);
                $moved++;
            }
        });

        $this->info("Moved to private storage: {$moved}");
        $this->info("Already private: {$alreadyPrivate}");
        $this->info("Missing files: {$missing}");

        return $missing > 0 ? self::FAILURE : self::SUCCESS;
    }
}
