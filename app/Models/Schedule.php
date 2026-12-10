<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Schedule extends Model
{
    public const STATUS_TERSEDIA = 'tersedia';
    public const STATUS_PENUH = 'penuh';
    public const STATUS_TIDAK_AKTIF = 'tidak_aktif';

    protected $table = 'schedules';

    protected $primaryKey = 'id_schedule';

    public $timestamps = false;

    protected $fillable = [
        'id_doctor',
        'id_therapist',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
        ];
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'id_doctor', 'id_doctor');
    }

    public function therapist(): BelongsTo
    {
        return $this->belongsTo(Therapist::class, 'id_therapist', 'id_therapist');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'id_schedule', 'id_schedule');
    }

    public function activeReservation(): HasOne
    {
        return $this->hasOne(Reservation::class, 'id_schedule', 'id_schedule')
            ->where('status', '<>', Reservation::STATUS_DIBATALKAN);
    }

    public function practitionerType(): string
    {
        return $this->id_doctor !== null ? 'Dokter' : 'Terapis';
    }

    public function practitionerName(): string
    {
        if ($this->id_doctor !== null) {
            return $this->doctor?->user?->nama ?? '-';
        }

        return $this->therapist?->user?->nama ?? '-';
    }

    public function practitionerSpecialty(): string
    {
        if ($this->id_doctor !== null) {
            return $this->doctor?->spesialisasi ?? '-';
        }

        return $this->therapist?->keahlian ?? '-';
    }
}
