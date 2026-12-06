<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    protected $fillable = [
        'car_id',
        'created_by',
        'waived_by',
        'customer_name',
        'customer_contact',
        'destination',
        'destination_type',
        'rate_type',
        'start_datetime',
        'end_datetime',
        'rental_type',
        'driver_name',
        'status',
        'base_rate',
        'custom_rate',
        'extra_charge_computed',
        'is_waived',
        'actual_return_datetime',
    ];

    public static function updateStatuses(): void
    {
        $now = now();

        static::where('status', 'Upcoming')
            ->where('start_datetime', '<', $now)
            ->where('end_datetime', '>', $now)
            ->update(['status' => 'Ongoing']);

        static::whereIn('status', ['Ongoing', 'Upcoming'])
            ->where('end_datetime', '<', $now)
            ->update(['status' => 'Overdue']);
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
