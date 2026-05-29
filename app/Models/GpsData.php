<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GpsData extends Model
{
    protected $table = 'gps_data';
    protected $primaryKey = null;
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = ['id_user', 'latitude', 'longitude', 'speed', 'altitude', 'satelites', 'timestamp'];

    protected $casts = [
        'id_user' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
        'speed' => 'float',
        'altitude' => 'float',
        'satelites' => 'integer',
        'timestamp' => 'datetime',
    ];
}
