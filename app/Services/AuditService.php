<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AuditService
{
    public function log(
        string $accion,
        ?string $tablaAfectada = null,
        ?int $idRegistroAfectado = null,
        mixed $detalles = null,
        ?int $userId = null
    ): void {
        try {
            if (! Schema::hasTable('bitacora')) {
                return;
            }

            if (is_array($detalles) || is_object($detalles)) {
                $detalles = json_encode($detalles, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            $data = [
                'id_user' => $userId ?: optional(Auth::user())->id_user ?: 0,
                'accion' => $accion,
                'tabla_afectada' => $tablaAfectada ?: 'sistema',
                'id_registro_afectado' => $idRegistroAfectado,
                'detalles' => $detalles,
                'fecha_accion' => now(),
            ];

            if (Schema::hasColumn('bitacora', 'ip')) {
                $data['ip'] = request()->ip();
            }

            if (Schema::hasColumn('bitacora', 'user_agent')) {
                $data['user_agent'] = substr((string) request()->userAgent(), 0, 255);
            }

            DB::table('bitacora')->insert($data);
        } catch (Throwable $e) {
            logger()->warning('No se pudo registrar bitácora.', [
                'accion' => $accion,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function register(string $accion, ?string $tablaAfectada = null, ?int $idRegistroAfectado = null, mixed $detalles = null, ?int $userId = null): void
    {
        $this->log($accion, $tablaAfectada, $idRegistroAfectado, $detalles, $userId);
    }

    public function record(string $accion, ?string $tablaAfectada = null, ?int $idRegistroAfectado = null, mixed $detalles = null, ?int $userId = null): void
    {
        $this->log($accion, $tablaAfectada, $idRegistroAfectado, $detalles, $userId);
    }
}
