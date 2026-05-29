<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\Mission;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MissionService
{
    public function create(array $data): Mission
    {
        return DB::transaction(function () use ($data) {
            $groupId = (int) ($data['id_grupo'] ?? 0);

            $busy = Mission::query()
                ->where('id_grupo', $groupId)
                ->where('stat_mis', 1)
                ->exists();

            if ($busy) {
                throw new RuntimeException('El grupo seleccionado ya tiene una misión activa.');
            }

            $data['cod_mis'] = $data['cod_mis'] ?? $this->nextCode();
            $data['nom_mis'] = $data['nom_mis'] ?? $data['cod_mis'];
            $data['fec_mis'] = $data['fec_mis'] ?? now();
            $data['stat_mis'] = $data['stat_mis'] ?? 1;

            return Mission::create($data);
        });
    }

    public function close(Mission $mission): Mission
    {
        return DB::transaction(function () use ($mission) {
            $mission->update([
                'stat_mis' => 0,
                'fin_mis' => now(),
            ]);

            InventoryItem::query()
                ->where('id_tipo_inventario', InventoryItem::TIPO_ESPECIALIZADO)
                ->where('estado_equipo', 'disponible')
                ->update(['estado_equipo' => 'en_observacion']);

            return $mission;
        });
    }

    public function nextCode(): string
    {
        $prefix = 'MIS-' . now()->format('Ym') . '-';

        $last = Mission::query()
            ->where('cod_mis', 'like', $prefix . '%')
            ->orderByDesc('cod_mis')
            ->value('cod_mis');

        $next = 1;

        if ($last && preg_match('/(\d+)$/', $last, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        return $prefix . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }
}
