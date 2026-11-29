<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\CarRate;
use Illuminate\Database\Seeder;

class CarRateSeeder extends Seeder
{
    public function run(): void
    {
        $rates = [
            'LAQ 7866' => [
                'Within Davao' => ['Under 12 Hours' => 1500, '12-24 Hours' => 3000],
                'Outside Davao' => ['Under 12 Hours' => 2000, '12-24 Hours' => 3500],
            ],
            'LAR 5720' => [
                'Within Davao' => ['Under 12 Hours' => 2000, '12-24 Hours' => 3500],
                'Outside Davao' => ['Under 12 Hours' => 2500, '12-24 Hours' => 4500],
            ],
            'LAT 5378' => [
                'Within Davao' => ['Under 12 Hours' => 2500, '12-24 Hours' => 4000],
                'Outside Davao' => ['Under 12 Hours' => 3000, '12-24 Hours' => 5000],
            ],
        ];

        foreach ($rates as $plateNumber => $destinations) {
            $car = Car::where('plate_number', $plateNumber)->firstOrFail();

            foreach ($destinations as $destinationType => $brackets) {
                foreach ($brackets as $durationBracket => $amount) {
                    CarRate::updateOrCreate(
                        [
                            'car_id' => $car->id,
                            'destination_type' => $destinationType,
                            'duration_bracket' => $durationBracket,
                        ],
                        ['amount' => $amount],
                    );
                }
            }
        }
    }
}
