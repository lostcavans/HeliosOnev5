<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Maintenance extends Model
{
    protected $table = 'mantenimientos';

    protected $primaryKey = 'id_mantenimiento';

    public $timestamps = true;

    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'id_equipo',
        'tipo_mantenimiento',
        'descripcion',
        'fecha_programada',
        'fecha_realizacion',
        'estado',
        'id_tecnico',
        'observaciones',
        'costo',
        'repuestos_utilizados',
        'created_by',
        'tipo_equipo',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'id_equipo' => 'integer',
        'fecha_programada' => 'date',
        'fecha_realizacion' => 'date',
        'id_tecnico' => 'integer',
        'costo' => 'decimal:2',
        'created_by' => 'integer',
        'updated_by' => 'integer',
        'deleted_by' => 'integer',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'id_equipo', 'id_item');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(HeliosUser::class, 'id_tecnico', 'id_user');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(HeliosUser::class, 'created_by', 'id_user');
    }
}
