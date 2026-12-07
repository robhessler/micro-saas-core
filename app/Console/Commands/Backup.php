<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

#[Signature('app:backup {--keep= : Days of backups to keep}')]
#[Description('Dump the MySQL database to storage/app/backups and prune old dumps')]
class Backup extends Command
{
    public function handle(): int
    {
        $config = config('database.connections.'.config('database.default'));

        if (($config['driver'] ?? null) !== 'mysql' && ($config['driver'] ?? null) !== 'mariadb') {
            $this->error('app:backup supports MySQL/MariaDB only.');

            return self::FAILURE;
        }

        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);
        $path = $dir.'/'.$config['database'].'-'.now()->format('Ymd-His').'.sql.gz';

        // Password goes through the environment so it never appears in the process list.
        $process = Process::fromShellCommandline(
            'mysqldump --single-transaction --quick --routines --no-tablespaces '
            .'-h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$DB_NAME" | gzip > "$OUT"',
            null,
            [
                'DB_HOST' => $config['host'],
                'DB_PORT' => (string) $config['port'],
                'DB_USER' => $config['username'],
                'DB_NAME' => $config['database'],
                'MYSQL_PWD' => (string) $config['password'],
                'OUT' => $path,
            ],
            null,
            3600,
        );
        $process->run();

        if (! $process->isSuccessful() || filesize($path) < 100) {
            @unlink($path);
            $this->error('Backup failed: '.trim($process->getErrorOutput()));

            return self::FAILURE;
        }

        $keep = (int) ($this->option('keep') ?? config('app.backup_keep_days', 14));
        $pruned = collect(File::files($dir))
            ->filter(fn ($file) => $file->getMTime() < now()->subDays($keep)->getTimestamp())
            ->each(fn ($file) => File::delete($file->getPathname()))
            ->count();

        $this->info("Backup written to {$path}".($pruned ? ", pruned {$pruned} old file(s)" : '').'.');

        return self::SUCCESS;
    }
}
