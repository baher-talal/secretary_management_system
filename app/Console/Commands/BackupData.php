<?php

namespace App\Console\Commands;

use App\Services\Backup;
use Illuminate\Console\Command;

class BackupData extends Command
{
    protected $signature = 'secretary:backup';
    protected $description = 'Backup the database and the uploaded files (old backups are pruned)';

    public function handle(): int
    {
        try {
            $path = Backup::create();
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info('Backup created: '.$path);
        return self::SUCCESS;
    }
}
