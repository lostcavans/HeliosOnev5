<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GasData extends Model
{
    protected $table = 'gas_data';
    protected $primaryKey = null;
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = ['id_user', 'timestamp', 'mq7_ppm', 'mq4_ppm', 'mq8_ppm'];

    protected $casts = [
        'id_user' => 'integer',
        'timestamp' => 'datetime',
        'mq7_ppm' => 'float',
        'mq4_ppm' => 'float',
        'mq8_ppm' => 'float',
    ];
}
