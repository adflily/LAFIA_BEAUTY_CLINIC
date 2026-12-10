<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    protected $table = 'doctors';

    protected $primaryKey = 'id_doctor';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'spesialisasi',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id_user');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'id_doctor', 'id_doctor');
    }
}
