<?php

namespace App\Console\Commands;

use App\Services\Backup;
use Illuminate\Console\Command;

class RestoreBackup extends Command
{
    protected $signature = 'secretary:restore {file : backup file name (inside the backup folder) or a full path} {--force : do not ask for confirmation}';
    protected $description = 'Restore the database and uploaded files from a backup (replaces ALL current data)';

    public function handle(): int
    {
        $file = $this->argument('file');
        $path = is_file($file) ? $file : Backup::directory().DIRECTORY_SEPARATOR.basename($file);

        if (! is_file($path)) {
            $this->error("Backup not found: $path");
            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm('This REPLACES all current data with the backup. Continue?')) {
            return self::FAILURE;
        }

        try {
            Backup::restore($path);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info('Backup restored.');
        return self::SUCCESS;
    }
}
