<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $table = 'bitacora';

    protected $primaryKey = 'id_bitacora';

    public $timestamps = false;

    protected $fillable = [
        'id_user',
        'accion',
        'tabla_afectada',
        'id_registro_afectado',
        'detalles',
        'fecha_accion',
        'ip',
        'user_agent',
    ];

    protected $casts = [
        'id_user' => 'integer',
        'id_registro_afectado' => 'integer',
        'fecha_accion' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(HeliosUser::class, 'id_user', 'id_user');
    }
}
