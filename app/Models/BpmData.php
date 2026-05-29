<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BpmData extends Model
{
    protected $table = 'bpm_data';
    protected $primaryKey = null;
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = ['id_user', 'bpm', 'SPo2', 'timestamp'];

    protected $casts = [
        'id_user' => 'integer',
        'bpm' => 'float',
        'SPo2' => 'float',
        'timestamp' => 'datetime',
    ];
}
