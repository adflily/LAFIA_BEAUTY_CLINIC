<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Therapist extends Model
{
    protected $table = 'therapists';

    protected $primaryKey = 'id_therapist';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'keahlian',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id_user');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'id_therapist', 'id_therapist');
    }
}
