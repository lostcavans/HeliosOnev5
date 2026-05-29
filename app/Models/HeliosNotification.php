<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HeliosNotification extends Model
{
    protected $table = 'notification';

    protected $primaryKey = 'id_not';

    public $timestamps = false;

    protected $fillable = [
        'id_user',
        'msg',
        'date_create',
        'date_end',
        'target',
        'status_not',
    ];

    protected $casts = [
        'id_user' => 'integer',
        'date_create' => 'datetime',
        'date_end' => 'date',
        'target' => 'integer',
        'status_not' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(HeliosUser::class, 'id_user', 'id_user');
    }
}