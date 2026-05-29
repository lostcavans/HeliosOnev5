<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mission extends Model
{
    protected $table = 'mision';

    protected $primaryKey = 'id_mis';

    public $timestamps = false;

    protected $fillable = [
        'cod_mis',
        'nom_mis',
        'des_mis',
        'nivel_mis',
        'tipo_mis',
        'ubicacion_lat',
        'ubicacion_lng',
        'id_grupo',
        'fec_mis',
        'stat_mis',
        'fin_mis',
    ];

    protected $casts = [
        'fec_mis' => 'datetime',
        'fin_mis' => 'datetime',
        'ubicacion_lat' => 'decimal:8',
        'ubicacion_lng' => 'decimal:8',
        'stat_mis' => 'integer',
        'id_grupo' => 'integer',
    ];

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupo::class, 'id_grupo', 'id_grupo');
    }

    public function group(): BelongsTo
    {
        return $this->grupo();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('stat_mis', 1);
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->active();
    }

    public function scopeClosed(Builder $query): Builder
    {
        return $query->where(function (Builder $subQuery): void {
            $subQuery->where('stat_mis', 0)
                ->orWhereNotNull('fin_mis');
        });
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->closed();
    }

    public function scopeConcluidas(Builder $query): Builder
    {
        return $query->closed();
    }

    public function scopeWithLocation(Builder $query): Builder
    {
        return $query
            ->whereNotNull('ubicacion_lat')
            ->whereNotNull('ubicacion_lng');
    }

    public function scopeConUbicacion(Builder $query): Builder
    {
        return $query->withLocation();
    }

    public function getEstadoTextoAttribute(): string
    {
        return (int) $this->stat_mis === 1 ? 'Activa' : 'Concluida';
    }

    public function getPrioridadTextoAttribute(): string
    {
        return match ($this->nivel_mis) {
            'baja' => 'Baja',
            'media' => 'Media',
            'alta' => 'Alta',
            'critica' => 'Crítica',
            default => 'No definida',
        };
    }

    public function getTipoTextoAttribute(): string
    {
        return match ($this->tipo_mis) {
            'incendio' => 'Incendio',
            'rescate' => 'Rescate',
            'busqueda' => 'Búsqueda',
            'evacuacion' => 'Evacuación',
            'medica' => 'Asistencia médica',
            'entrenamiento' => 'Entrenamiento',
            'otra' => 'Otra',
            default => 'No definido',
        };
    }
}