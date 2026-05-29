<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    public const TIPO_COMUN = 1;
    public const TIPO_ESPECIALIZADO = 2;
    public const TIPO_REPUESTO = 3;

    protected $table = 'almacen';

    protected $primaryKey = 'id_item';

    public $timestamps = true;

    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'id_tipo_inventario',
        'nombre',
        'descripcion',
        'categoria',
        'id_categoria',
        'cantidad',
        'unidad_medida',
        'minimo_stock',
        'ubicacion',
        'foto_item',
        'estado_equipo',
        'mantenimiento_programado',
        'proximo_mantenimiento',
        'id_responsable',
    ];

    protected $casts = [
        'id_tipo_inventario' => 'integer',
        'id_categoria' => 'integer',
        'cantidad' => 'integer',
        'minimo_stock' => 'integer',
        'mantenimiento_programado' => 'boolean',
        'proximo_mantenimiento' => 'date',
        'id_responsable' => 'integer',
    ];

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(HeliosUser::class, 'id_responsable', 'id_user');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'id_item', 'id_item');
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class, 'id_equipo', 'id_item');
    }

    public function scopeSpecialized(Builder $query): Builder
    {
        return $query->where('id_tipo_inventario', self::TIPO_ESPECIALIZADO);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('estado_equipo', 'disponible');
    }

    public function scopeNeedsMaintenance(Builder $query): Builder
    {
        return $query->where('id_tipo_inventario', self::TIPO_ESPECIALIZADO)
            ->whereNotIn('estado_equipo', ['disponible']);
    }
}
