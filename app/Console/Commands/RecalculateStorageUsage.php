<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class RecalculateStorageUsage extends Command
{
    protected $signature = 'storage:recalculate-usage
                            {--user= : Recalculate a specific user ID}';

    protected $description = 'Recalculate storage usage for all users';

    public function handle(): int
    {
        $disk = Storage::disk('local');

        $userId = $this->option('user');

        $users = User::query()
            ->when($userId, fn ($query) => $query->whereKey($userId))
            ->select(['id', 'storage_used_bytes'])
            ->orderBy('id');

        $processed = 0;

        $this->info('Starting storage usage recalculation...');

        $users->chunkById(100, function ($batch) use (
            $disk,
            &$processed
        ) {
            foreach ($batch as $user) {
                $directory = 'projects/'.$user->id;

                $totalBytes = 0;

                if ($disk->directoryExists($directory)) {
                    foreach ($disk->allFiles($directory) as $file) {
                        $totalBytes += $disk->size($file);
                    }
                }

                User::query()
                    ->whereKey($user->id)
                    ->update([
                        'storage_used_bytes' => $totalBytes,
                    ]);

                $processed++;

                $this->line(
                    "User {$user->id}: "
                        .number_format($totalBytes)
                        .' bytes'
                );
            }
        });

        $this->newLine();

        $this->info(
            "Successfully recalculated {$processed} user(s)."
        );

        return self::SUCCESS;
    }
}
