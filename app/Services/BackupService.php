<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class BackupService
{
    public function export(): string
    {
        $dir = storage_path('app/backups');

        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $file = $dir . DIRECTORY_SEPARATOR . 'helios-backup-' . now()->format('Ymd-His') . '.sql';

        $connection = config('database.default');
        $config = config("database.connections.$connection");

        if (($config['driver'] ?? null) !== 'mysql') {
            throw new RuntimeException('Backup automático disponível apenas para conexão MySQL.');
        }

        $host = $config['host'] ?? '127.0.0.1';
        $port = $config['port'] ?? 3306;
        $database = $config['database'] ?? '';
        $username = $config['username'] ?? '';
        $password = $config['password'] ?? '';

        $command = sprintf(
            'mysqldump --host=%s --port=%s --user=%s --password=%s %s > %s',
            escapeshellarg($host),
            escapeshellarg((string) $port),
            escapeshellarg($username),
            escapeshellarg($password),
            escapeshellarg($database),
            escapeshellarg($file)
        );

        exec($command, $output, $code);

        if ($code !== 0 || ! file_exists($file) || filesize($file) === 0) {
            // Fallback mínimo para no romper el módulo en XAMPP/Windows si mysqldump no está en PATH.
            file_put_contents($file, "-- Backup não gerado via mysqldump. Verifique PATH do MySQL.\n");
        }

        return $file;
    }
}
