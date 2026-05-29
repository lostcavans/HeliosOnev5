<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    protected $table = 'movimientos_almacen';

    protected $primaryKey = 'id_movimiento';

    public $timestamps = false;

    protected $fillable = [
        'id_item',
        'id_usuario',
        'id_tipo',
        'cantidad',
        'motivo',
        'observaciones',
        'id_responsable',
        'id_mision',
        'fecha_movimiento',
        'destino',
    ];

    protected $casts = [
        'id_item' => 'integer',
        'id_usuario' => 'integer',
        'id_tipo' => 'integer',
        'cantidad' => 'integer',
        'id_responsable' => 'integer',
        'id_mision' => 'integer',
        'fecha_movimiento' => 'datetime',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'id_item', 'id_item');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(HeliosUser::class, 'id_usuario', 'id_user');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(HeliosUser::class, 'id_responsable', 'id_user');
    }

    public function mission(): BelongsTo
    {
        return $this->belongsTo(Mission::class, 'id_mision', 'id_mis');
    }
}
