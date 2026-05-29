<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CompleteBackupService
{
    /**
     * Restaura un archivo SQL.
     *
     * Importante:
     * No se usa DB::transaction() porque un backup SQL real contiene comandos
     * como DROP TABLE, CREATE TABLE, ALTER TABLE, START TRANSACTION y COMMIT.
     * En MySQL/MariaDB esos comandos pueden cerrar transacciones implícitamente.
     * Si Laravel intenta hacer rollback/commit después de eso, aparece:
     *
     * There is no active transaction
     */
    public function restore(UploadedFile $file): array
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        $path = $file->getRealPath();

        if (! $path || ! is_file($path)) {
            throw new RuntimeException('Arquivo de backup inválido.');
        }

        $pdo = DB::connection()->getPdo();

        $executed = 0;
        $buffer = '';
        $lineNumber = 0;

        $this->prepareConnection($pdo);

        $handle = fopen($path, 'rb');

        if (! $handle) {
            throw new RuntimeException('Não foi possível abrir o arquivo de backup.');
        }

        try {
            while (($line = fgets($handle)) !== false) {
                $lineNumber++;
                $trimmed = trim($line);

                if ($trimmed === '') {
                    continue;
                }

                if ($this->isIgnorableLine($trimmed)) {
                    continue;
                }

                /*
                 * Ignora comandos transacionais do dump para evitar conflito
                 * con la conexión PDO/Laravel.
                 */
                if ($this->isTransactionControlStatement($trimmed)) {
                    continue;
                }

                $buffer .= $line;

                if ($this->statementIsComplete($buffer)) {
                    $statement = trim($buffer);
                    $buffer = '';

                    if ($statement === '') {
                        continue;
                    }

                    $statement = rtrim($statement, ";\r\n\t ");

                    if ($statement === '') {
                        continue;
                    }

                    try {
                        $pdo->exec($statement);
                        $executed++;
                    } catch (\Throwable $e) {
                        throw new RuntimeException(
                            'Erro ao restaurar backup depois de ' . $executed .
                            ' comandos. Linha aproximada ' . $lineNumber .
                            '. Comando iniciado por: ' . $this->statementPreview($statement) .
                            '. Erro original: ' . $e->getMessage(),
                            0,
                            $e
                        );
                    }
                }
            }

            $remaining = trim($buffer);

            if ($remaining !== '') {
                $remaining = rtrim($remaining, ";\r\n\t ");

                if ($remaining !== '' && ! $this->isTransactionControlStatement($remaining)) {
                    try {
                        $pdo->exec($remaining);
                        $executed++;
                    } catch (\Throwable $e) {
                        throw new RuntimeException(
                            'Erro ao restaurar backup no comando final. Comando iniciado por: ' .
                            $this->statementPreview($remaining) .
                            '. Erro original: ' . $e->getMessage(),
                            0,
                            $e
                        );
                    }
                }
            }
        } finally {
            fclose($handle);
            $this->restoreConnection($pdo);
        }

        return [
            'statements' => $executed,
        ];
    }

    private function prepareConnection(\PDO $pdo): void
    {
        $commands = [
            'SET FOREIGN_KEY_CHECKS = 0',
            'SET UNIQUE_CHECKS = 0',
            'SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO"',
            'SET NAMES utf8mb4',
        ];

        foreach ($commands as $command) {
            try {
                $pdo->exec($command);
            } catch (\Throwable) {
                // Mantiene compatibilidad si algún servidor no acepta una directiva.
            }
        }
    }

    private function restoreConnection(\PDO $pdo): void
    {
        $commands = [
            'SET UNIQUE_CHECKS = 1',
            'SET FOREIGN_KEY_CHECKS = 1',
        ];

        foreach ($commands as $command) {
            try {
                $pdo->exec($command);
            } catch (\Throwable) {
                // No interrumpe la respuesta si falla la restauración de una directiva.
            }
        }
    }

    private function isIgnorableLine(string $line): bool
    {
        if ($line === '') {
            return true;
        }

        if (str_starts_with($line, '--')) {
            return true;
        }

        if (str_starts_with($line, '#')) {
            return true;
        }

        return false;
    }

    private function isTransactionControlStatement(string $statement): bool
    {
        $normalized = strtoupper(trim(rtrim($statement, ';')));

        $ignored = [
            'START TRANSACTION',
            'BEGIN',
            'COMMIT',
            'ROLLBACK',
            'SET AUTOCOMMIT = 0',
            'SET AUTOCOMMIT=0',
            'SET AUTOCOMMIT = 1',
            'SET AUTOCOMMIT=1',
        ];

        foreach ($ignored as $command) {
            if ($normalized === $command) {
                return true;
            }
        }

        return false;
    }

    private function statementIsComplete(string $sql): bool
    {
        $length = strlen($sql);
        $inSingle = false;
        $inDouble = false;
        $escaped = false;

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];

            if ($escaped) {
                $escaped = false;
                continue;
            }

            if ($char === '\\') {
                $escaped = true;
                continue;
            }

            if ($char === "'" && ! $inDouble) {
                $inSingle = ! $inSingle;
                continue;
            }

            if ($char === '"' && ! $inSingle) {
                $inDouble = ! $inDouble;
                continue;
            }
        }

        if ($inSingle || $inDouble) {
            return false;
        }

        return str_ends_with(rtrim($sql), ';');
    }

    private function statementPreview(string $statement): string
    {
        $preview = preg_replace('/\s+/', ' ', trim($statement)) ?: '';

        return mb_substr($preview, 0, 180);
    }
}
