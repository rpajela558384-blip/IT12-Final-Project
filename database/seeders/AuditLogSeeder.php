<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Illuminate\Database\Seeder;

class AuditLogSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::whereIn('username', ['admin', 'hazel', 'paula'])->get();
        $customerNames = ['John Smith', 'Maria Santos', 'David Cruz', 'Sarah Johnson', 'Michael Tan', 'Anna Reyes'];
        $bookings = Booking::whereIn('customer_name', $customerNames)->get();
        $waivedBookings = $bookings->where('is_waived', true)->values();
        $cars = Car::all();

        foreach (range(1, 10) as $index) {
            if ($index % 3 === 0) {
                $car = $cars->random();
                $action = 'Updated Car Status';
                $targetTable = 'cars';
                $targetId = $car->id;
                $details = sprintf(
                    'Updated the status of %s %s (Plate: %s) to %s.',
                    $car->make,
                    $car->model,
                    $car->plate_number,
                    $car->status,
                );
            } else {
                $action = fake()->randomElement(['Created Booking', 'Updated Booking', 'Waived Late Fee']);
                $booking = $action === 'Waived Late Fee'
                    ? $waivedBookings->random()
                    : $bookings->random();
                $targetTable = 'bookings';
                $targetId = $booking->id;
                $details = match ($action) {
                    'Waived Late Fee' => sprintf(
                        'Waived ₱%s late fee for booking #%d for %s.',
                        number_format((float) $booking->extra_charge_computed, 2),
                        $booking->id,
                        $booking->customer_name,
                    ),
                    'Updated Booking' => sprintf('Updated booking #%d for %s.', $booking->id, $booking->customer_name),
                    default => sprintf('Created booking #%d for %s.', $booking->id, $booking->customer_name),
                };
            }

            AuditLog::create([
                'user_id' => $users->random()->id,
                'action' => $action,
                'target_table' => $targetTable,
                'target_id' => $targetId,
                'details' => $details,
            ]);
        }
    }
}
