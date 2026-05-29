<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Services\CompleteBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function index(): View
    {
        /*
         * Vista real usada por el sistema:
         * resources/views/backups/index.blade.php
         */
        return view('backups.index');
    }

    public function export(AuditService $audit): StreamedResponse
    {
        $filename = 'helios-complete-backup-' . now()->format('Ymd-His') . '.sql';

        $audit->log('exportar_backup_completo', 'backup', null, [
            'filename' => $filename,
            'mode' => 'structure_and_data',
            'engine' => 'laravel_pdo_show_create_table',
        ]);

        return response()->streamDownload(function () {
            $this->streamCompleteSqlBackup();
        }, $filename, [
            'Content-Type' => 'application/sql; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function import(Request $request, CompleteBackupService $backupService, AuditService $audit): RedirectResponse
    {
        $request->validate([
            'backup' => ['required', 'file', 'mimes:sql,txt', 'max:102400'],
        ]);

        $result = $backupService->restore($request->file('backup'));

        $audit->log('importar_backup_completo', 'backup', null, [
            'filename' => $request->file('backup')->getClientOriginalName(),
            'statements' => $result['statements'] ?? null,
        ]);

        return redirect()
            ->route('backups.index')
            ->with('success', 'Backup restaurado correctamente. Comandos ejecutados: ' . ($result['statements'] ?? 0));
    }

    private function streamCompleteSqlBackup(): void
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        $connection = DB::connection();
        $pdo = $connection->getPdo();
        $database = $connection->getDatabaseName();

        $this->out('-- Helios One v5 SQL Dump');
        $this->out('-- Compatible con importación MySQL/MariaDB');
        $this->out('-- Host: ' . (string) config('database.connections.' . config('database.default') . '.host'));
        $this->out('-- Database: `' . $database . '`');
        $this->out('-- Generated at: ' . now()->format('Y-m-d H:i:s'));
        $this->out('');

        $this->out('SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";');
        $this->out('SET time_zone = "+00:00";');
        $this->out('SET FOREIGN_KEY_CHECKS = 0;');
        $this->out('SET UNIQUE_CHECKS = 0;');
        $this->out('SET AUTOCOMMIT = 0;');
        $this->out('START TRANSACTION;');
        $this->out('');
        $this->out('/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;');
        $this->out('/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;');
        $this->out('/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;');
        $this->out('/*!40101 SET NAMES utf8mb4 */;');
        $this->out('');

        $tables = $this->listBaseTables($pdo, $database);
        $views = $this->listViews($pdo, $database);

        foreach ($tables as $table) {
            $this->dumpTable($pdo, $table);
        }

        foreach ($views as $view) {
            $this->dumpView($pdo, $view);
        }

        $this->out('');
        $this->out('COMMIT;');
        $this->out('SET AUTOCOMMIT = 1;');
        $this->out('SET UNIQUE_CHECKS = 1;');
        $this->out('SET FOREIGN_KEY_CHECKS = 1;');
        $this->out('');
        $this->out('/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;');
        $this->out('/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;');
        $this->out('/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;');
        $this->out('');
        $this->out('-- End of dump');
    }

    private function listBaseTables(\PDO $pdo, string $database): array
    {
        $sql = "
            SELECT TABLE_NAME
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = :database
              AND TABLE_TYPE = 'BASE TABLE'
            ORDER BY TABLE_NAME
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['database' => $database]);

        return array_map('strval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    private function listViews(\PDO $pdo, string $database): array
    {
        $sql = "
            SELECT TABLE_NAME
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = :database
              AND TABLE_TYPE = 'VIEW'
            ORDER BY TABLE_NAME
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['database' => $database]);

        return array_map('strval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    private function dumpTable(\PDO $pdo, string $table): void
    {
        $quotedTable = $this->qi($table);

        $this->out('');
        $this->out('-- --------------------------------------------------------');
        $this->out('--');
        $this->out('-- Table structure for table `' . $table . '`');
        $this->out('--');
        $this->out('');
        $this->out('DROP TABLE IF EXISTS ' . $quotedTable . ';');

        $create = $pdo->query('SHOW CREATE TABLE ' . $quotedTable)->fetch(\PDO::FETCH_ASSOC);
        $createSql = $create['Create Table'] ?? array_values($create)[1] ?? null;

        if ($createSql) {
            $this->out($createSql . ';');
        }

        $columns = $this->tableColumns($pdo, $table);

        if (empty($columns)) {
            return;
        }

        $count = (int) $pdo->query('SELECT COUNT(*) FROM ' . $quotedTable)->fetchColumn();

        $this->out('');
        $this->out('--');
        $this->out('-- Dumping data for table `' . $table . '`');
        $this->out('--');
        $this->out('');

        if ($count === 0) {
            $this->out('-- Table `' . $table . '` has no data.');
            return;
        }

        $columnSql = implode(', ', array_map(fn ($column) => $this->qi($column), $columns));
        $offset = 0;
        $limit = 300;

        while ($offset < $count) {
            $stmt = $pdo->query('SELECT * FROM ' . $quotedTable . ' LIMIT ' . $limit . ' OFFSET ' . $offset);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            if (empty($rows)) {
                break;
            }

            $values = [];

            foreach ($rows as $row) {
                $values[] = '(' . implode(', ', array_map(
                    fn ($column) => $this->sqlValue($pdo, $row[$column] ?? null),
                    $columns
                )) . ')';
            }

            $this->out('INSERT INTO ' . $quotedTable . ' (' . $columnSql . ') VALUES');
            $this->out(implode(",\n", $values) . ';');
            $this->out('');

            $offset += $limit;
        }
    }

    private function dumpView(\PDO $pdo, string $view): void
    {
        $quotedView = $this->qi($view);

        $this->out('');
        $this->out('-- --------------------------------------------------------');
        $this->out('--');
        $this->out('-- View structure for view `' . $view . '`');
        $this->out('--');
        $this->out('');
        $this->out('DROP VIEW IF EXISTS ' . $quotedView . ';');

        $create = $pdo->query('SHOW CREATE VIEW ' . $quotedView)->fetch(\PDO::FETCH_ASSOC);
        $createSql = $create['Create View'] ?? array_values($create)[1] ?? null;

        if ($createSql) {
            $this->out($createSql . ';');
        }
    }

    private function tableColumns(\PDO $pdo, string $table): array
    {
        $stmt = $pdo->query('SHOW COLUMNS FROM ' . $this->qi($table));

        return array_map(
            fn ($row) => (string) $row['Field'],
            $stmt->fetchAll(\PDO::FETCH_ASSOC)
        );
    }

    private function sqlValue(\PDO $pdo, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        $value = (string) $value;

        /*
         * Si hay bytes no imprimibles, exporta como HEX para evitar SQL inválido.
         */
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $value)) {
            return '0x' . strtoupper(bin2hex($value));
        }

        return $pdo->quote($value);
    }

    private function qi(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }

    private function out(string $line = ''): void
    {
        echo $line . "\n";

        if (ob_get_level() > 0) {
            @ob_flush();
        }

        @flush();
    }
}
