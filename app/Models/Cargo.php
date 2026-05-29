<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cargo extends Model
{
    protected $table = 'cargo';

    protected $primaryKey = 'id_cargo';

    public $timestamps = false;

    protected $fillable = [
        'nom_cargo',
        'stat_cargo',
        'descripcion',
        'peso_acceso',
    ];

    public function usuarios(): HasMany
    {
        return $this->hasMany(HeliosUser::class, 'id_cargo', 'id_cargo');
    }
}