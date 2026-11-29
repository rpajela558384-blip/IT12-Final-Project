<?php

namespace Database\Seeders;

use App\Models\Car;
use Illuminate\Database\Seeder;

class CarSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['make' => 'Toyota', 'model' => 'Vios', 'plate_number' => 'LAQ 7866', 'transmission' => 'Automatic', 'seats' => 5],
            ['make' => 'Toyota', 'model' => 'Avanza', 'plate_number' => 'LAR 5720', 'transmission' => 'Automatic', 'seats' => 7],
            ['make' => 'Nissan', 'model' => 'Navara', 'plate_number' => 'LAT 5378', 'transmission' => 'Automatic', 'seats' => 5],
        ] as $car) {
            Car::updateOrCreate(
                ['plate_number' => $car['plate_number']],
                [
                    ...$car,
                    'status' => 'Available',
                    'unavailable_reason' => null,
                    'is_disabled' => false,
                ],
            );
        }
    }
}
