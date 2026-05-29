<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class HeliosUser extends Authenticatable
{
    use Notifiable;

    protected $table = 'user';

    protected $primaryKey = 'id_user';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'id_dis',
        'nom_user',
        'apel_user',
        'cel_user',
        'cel_emergencia',
        'dir_user',
        'fec_nac_user',
        'lugar_nacimiento',
        'nacionalidad',
        'estado_civil',
        'tipo_sangre',
        'email_user',
        'CI_user',
        'gen_user',
        'pass_user',
        'status_user',
        'foto_user',
        'id_cargo',
        'rango',
        'matricula',
        'fecha_ingreso',
        'departamento',
        'estacion',
        'especialidad',
        'turno',
        'created_by',
        'status_observaciones',
    ];

    protected $hidden = [
        'pass_user',
        'remember_token',
    ];

    protected $casts = [
        'fec_nac_user' => 'date',
        'fecha_ingreso' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function getAuthPassword(): string
    {
        return (string) $this->pass_user;
    }

    public function getAuthIdentifierName(): string
    {
        return 'id_user';
    }

    public function getEmailForPasswordReset(): string
    {
        return (string) $this->email_user;
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim(($this->nom_user ?? '') . ' ' . ($this->apel_user ?? ''));
    }

    public function cargo(): BelongsTo
    {
        return $this->belongsTo(Cargo::class, 'id_cargo', 'id_cargo');
    }

    public function role(): BelongsTo
    {
        return $this->cargo();
    }

    public function grupos(): BelongsToMany
    {
        return $this->belongsToMany(
            Grupo::class,
            'user_grup',
            'id_user',
            'id_grupo'
        );
    }

    public function groups(): BelongsToMany
    {
        return $this->grupos();
    }

    public function latestBpm(): HasOne
    {
        return $this->hasOne(BpmData::class, 'id_user', 'id_user')->latest('timestamp');
    }

    public function latestGas(): HasOne
    {
        return $this->hasOne(GasData::class, 'id_user', 'id_user')->latest('timestamp');
    }

    public function latestGps(): HasOne
    {
        return $this->hasOne(GpsData::class, 'id_user', 'id_user')->latest('timestamp');
    }

    public function latestPrediction(): HasOne
    {
        return $this->hasOne(AiPrediction::class, 'id_user', 'id_user')->latest('created_at');
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('status_user', 1);
    }
}
