<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceAssignment extends Model
{
    protected $table = 'asignacion_equipos_especializados';

    protected $primaryKey = 'id_asignacion';

    public $timestamps = false;

    protected $fillable = [
        'id_user',
        'id_item',
        'fecha_asignacion',
        'fecha_desasignacion',
        'estado',
        'id_asignador',
        'observaciones',
        'ino_path',
        'pdf_path',
    ];

    protected $casts = [
        'id_user' => 'integer',
        'id_item' => 'integer',
        'fecha_asignacion' => 'datetime',
        'fecha_desasignacion' => 'datetime',
        'id_asignador' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(HeliosUser::class, 'id_user', 'id_user');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'id_item', 'id_item');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(HeliosUser::class, 'id_asignador', 'id_user');
    }
}
