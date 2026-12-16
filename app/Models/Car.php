<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Car extends Model
{
    protected $fillable = [
        'make',
        'model',
        'plate_number',
        'transmission',
        'seats',
        'status',
        'unavailable_reason',
        'is_disabled',
        'fuel_type',
        'year',
        'color',
        'insurance_expiry',
        'registration_expiry',
    ];

    protected $casts = [
        'insurance_expiry' => 'date',
        'registration_expiry' => 'date',
    ];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function rates(): HasMany
    {
        return $this->hasMany(CarRate::class);
    }

    public function unavailabilities(): HasMany
    {
        return $this->hasMany(CarUnavailability::class);
    }
}
