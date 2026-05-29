<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiPrediction extends Model
{
    protected $table = 'ai_predictions';

    protected $primaryKey = 'id_pred';

    public $timestamps = false;

    protected $fillable = [
        'id_user',
        'predicted_code',
        'predicted_name',
        'probability',
        'horizon_sec',
        'model_version',
        'features_json',
        'sensor_ts',
        'created_at',
    ];

    protected $casts = [
        'id_user' => 'integer',
        'predicted_code' => 'integer',
        'probability' => 'decimal:5',
        'horizon_sec' => 'integer',
        'features_json' => 'array',
        'sensor_ts' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(HeliosUser::class, 'id_user', 'id_user');
    }
}