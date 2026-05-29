<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Grupo extends Model
{
    protected $table = 'grupo';

    protected $primaryKey = 'id_grupo';

    public $timestamps = false;

    protected $fillable = [
        'nom_grup',
        'stat_grupo',
    ];

    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(
            HeliosUser::class,
            'user_grup',
            'id_grupo',
            'id_user'
        );
    }

    public function members(): BelongsToMany
    {
        return $this->usuarios();
    }

    public function missions(): HasMany
    {
        return $this->hasMany(Mission::class, 'id_grupo', 'id_grupo');
    }

    public function activeMissions(): HasMany
    {
        return $this->missions()->where('stat_mis', 1);
    }

    public function activeMission(): HasOne
    {
        return $this->hasOne(Mission::class, 'id_grupo', 'id_grupo')
            ->where('stat_mis', 1)
            ->latest('fec_mis');
    }

    public function isFree(): bool
    {
        return ! $this->activeMissions()->exists();
    }
}
