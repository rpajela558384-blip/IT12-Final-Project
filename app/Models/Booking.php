<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $fillable = [
        'car_id',
        'customer_id',
        'created_by',
        'waived_by',
        'waived_reason',
        'waived_at',
        'customer_name',
        'customer_contact',
        'destination',
        'destination_type',
        'rate_type',
        'start_datetime',
        'end_datetime',
        'start_mileage',
        'rental_type',
        'driver_name',
        'status',
        'base_rate',
        'custom_rate',
        'extra_charge_computed',
        'is_waived',
        'actual_return_datetime',
        'id_type',
        'id_number',
        'id_image_path',
        'agreement_signed',
        'signed_at',
        'signed_by',
        'destination_acknowledged',
        'return_mileage',
        'return_condition',
        'return_fuel_level',
        'return_cleanliness',
        'return_damage_notes',
    ];

    protected $casts = [
        'agreement_signed' => 'boolean',
        'destination_acknowledged' => 'boolean',
        'signed_at' => 'datetime',
        'waived_at' => 'datetime',
    ];

    public static function updateStatuses(): void
    {
        $now = now();

        // 1. Handle Upcoming -> Ongoing (with conflict checks)
        $upcomingBookings = static::where('status', 'Upcoming')
            ->where('start_datetime', '<', $now)
            ->get();

        foreach ($upcomingBookings as $booking) {
            // Check if the car is already in use by an Ongoing or Overdue booking
            $carInUse = static::where('car_id', $booking->car_id)
                ->where('id', '!=', $booking->id)
                ->whereIn('status', ['Ongoing', 'Overdue'])
                ->exists();

            // Check if the car is manually set to Unavailable
            $carUnavailable = $booking->car->status === 'Unavailable';

            if ($carInUse || $carUnavailable) {
                $booking->update(['status' => 'Needs Attention']);
            } else {
                $booking->update(['status' => 'Ongoing']);
            }
        }

        // 2. Handle Ongoing/Upcoming -> Overdue
        static::whereIn('status', ['Ongoing', 'Upcoming'])
            ->where('end_datetime', '<', $now)
            ->update(['status' => 'Overdue']);
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }
}
