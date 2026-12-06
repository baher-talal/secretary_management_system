<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDO;
use RuntimeException;
use ZipArchive;

/**
 * Backups made of one .zip: database.sql (pure PHP dump, no mysqldump needed) + uploaded files + manifest.json.
 * Works with MySQL/MariaDB and SQLite. Restore needs the same database type.
 */
class Backup
{
    private const SEPARATOR = "\n-- @@ --\n";
    private const FILE_DIRS = ['documents', 'tasks'];

    public static function directory(): string
    {
        $dir = config('secretary.backup_path') ?: storage_path('app/private/backups');
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException("Cannot create the backup folder: $dir");
        }
        return rtrim($dir, '/\\');
    }

    /** Backup files, newest first: [['name','size','time']] */
    public static function all(): array
    {
        $out = [];
        foreach (glob(self::directory().DIRECTORY_SEPARATOR.'backup-*.zip') ?: [] as $f) {
            $out[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)];
        }
        usort($out, fn ($a, $b) => $b['time'] <=> $a['time'] ?: strcmp($b['name'], $a['name']));
        return $out;
    }

    public static function path(string $name): string
    {
        abort_unless(preg_match('/^backup-[0-9]{8}-[0-9]{6}\.zip$/', $name), 404);
        $path = self::directory().DIRECTORY_SEPARATOR.$name;
        abort_unless(is_file($path), 404);
        return $path;
    }

    public static function delete(string $name): void
    {
        @unlink(self::path($name));
    }

    /** Creates a backup and returns its full path. */
    public static function create(): string
    {
        @set_time_limit(0);
        $stamp = now()->format('Ymd-His');
        $zipPath = self::directory().DIRECTORY_SEPARATOR."backup-$stamp.zip";
        $sqlPath = tempnam(sys_get_temp_dir(), 'sec-sql');

        try {
            self::dump($sqlPath);

            $zip = new ZipArchive;
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Cannot create the backup file');
            }
            $zip->addFile($sqlPath, 'database.sql');
            $zip->addFromString('manifest.json', json_encode([
                'app' => config('app.name'), 'created_at' => now()->toDateTimeString(),
                'driver' => DB::connection()->getDriverName(), 'database' => DB::connection()->getDatabaseName(),
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

            $disk = Storage::disk('local');
            foreach (self::FILE_DIRS as $dir) {
                foreach ($disk->allFiles($dir) as $file) $zip->addFile($disk->path($file), 'files/'.$file);
            }
            $zip->close();
        } finally {
            @unlink($sqlPath);
        }

        self::prune();
        return $zipPath;
    }

    /** Removes backups older than the retention period. */
    public static function prune(): int
    {
        $limit = now()->subDays(max(1, (int) config('secretary.backup_keep_days')))->timestamp;
        $removed = 0;
        foreach (self::all() as $b) {
            if ($b['time'] < $limit) { @unlink(self::directory().DIRECTORY_SEPARATOR.$b['name']); $removed++; }
        }
        return $removed;
    }

    /** Replaces the database and the uploaded files with the content of a backup. */
    public static function restore(string $zipPath): void
    {
        @set_time_limit(0);
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) throw new RuntimeException('Not a valid backup file');

        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true) ?: [];
        $sql = $zip->getFromName('database.sql');
        if ($sql === false) throw new RuntimeException('The backup has no database.sql');
        if (($manifest['driver'] ?? null) && $manifest['driver'] !== DB::connection()->getDriverName()) {
            throw new RuntimeException('The backup was made on a '.$manifest['driver'].' database, this server uses '.DB::connection()->getDriverName());
        }

        // database
        $pdo = DB::connection()->getPdo();
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') $pdo->exec('PRAGMA foreign_keys = OFF');
        else $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

        foreach (self::tables($pdo, $driver) as $table) $pdo->exec('DROP TABLE IF EXISTS '.self::q($table));
        foreach (explode(self::SEPARATOR, $sql) as $statement) {
            if (trim($statement) !== '') $pdo->exec($statement);
        }

        if ($driver === 'sqlite') $pdo->exec('PRAGMA foreign_keys = ON');
        else $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

        // files
        $disk = Storage::disk('local');
        foreach (self::FILE_DIRS as $dir) $disk->deleteDirectory($dir);
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (! str_starts_with($name, 'files/') || str_ends_with($name, '/') || str_contains($name, '..')) continue;
            $disk->put(substr($name, 6), $zip->getStream($name));
        }
        $zip->close();
    }

    // ------------------------------------------------------------------ dump

    private static function q(string $name): string
    {
        return DB::connection()->getDriverName() === 'sqlite' ? '"'.str_replace('"', '""', $name).'"' : '`'.str_replace('`', '``', $name).'`';
    }

    private static function tables(PDO $pdo, string $driver): array
    {
        if ($driver === 'sqlite') {
            return $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN);
        }
        return $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    }

    private static function dump(string $target): void
    {
        $pdo = DB::connection()->getPdo();
        $driver = DB::connection()->getDriverName();
        if (! in_array($driver, ['sqlite', 'mysql', 'mariadb'], true)) throw new RuntimeException("Unsupported database: $driver");

        $fh = fopen($target, 'w');
        foreach (self::tables($pdo, $driver) as $table) {
            if ($driver === 'sqlite') {
                $create = $pdo->query('SELECT sql FROM sqlite_master WHERE type = \'table\' AND name = '.$pdo->quote($table))->fetchColumn();
            } else {
                $create = $pdo->query('SHOW CREATE TABLE '.self::q($table))->fetch(PDO::FETCH_NUM)[1];
            }
            fwrite($fh, $create.self::SEPARATOR);

            if ($driver === 'sqlite') { // SQLite keeps indexes as separate objects
                $indexes = $pdo->query('SELECT sql FROM sqlite_master WHERE type = \'index\' AND sql IS NOT NULL AND tbl_name = '.$pdo->quote($table))->fetchAll(PDO::FETCH_COLUMN);
                foreach ($indexes as $index) fwrite($fh, $index.self::SEPARATOR);
            }

            $stmt = $pdo->query('SELECT * FROM '.self::q($table));
            $columns = null; $batch = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $columns ??= implode(',', array_map([self::class, 'q'], array_keys($row)));
                $batch[] = '('.implode(',', array_map(fn ($v) => self::value($pdo, $v), $row)).')';
                if (count($batch) >= 200) {
                    fwrite($fh, 'INSERT INTO '.self::q($table)." ($columns) VALUES ".implode(',', $batch).self::SEPARATOR);
                    $batch = [];
                }
            }
            if ($batch) fwrite($fh, 'INSERT INTO '.self::q($table)." ($columns) VALUES ".implode(',', $batch).self::SEPARATOR);
        }
        fclose($fh);
    }

    private static function value(PDO $pdo, $v): string
    {
        if ($v === null) return 'NULL';
        if (is_int($v) || is_float($v)) return (string) $v;
        return $pdo->quote((string) $v);
    }
}
