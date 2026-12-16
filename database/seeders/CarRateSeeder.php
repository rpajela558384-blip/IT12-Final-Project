<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\CarRate;
use Illuminate\Database\Seeder;

class CarRateSeeder extends Seeder
{
    public function run(): void
    {
        $ratesByPlate = [
            'LAQ 7866' => [
                'Within Davao' => [1500, 3000],
                'Outside Davao' => [2000, 3500],
            ],
            'LAR 5720' => [
                'Within Davao' => [2000, 3500],
                'Outside Davao' => [2500, 4500],
            ],
            'LAT 5378' => [
                'Within Davao' => [2500, 4000],
                'Outside Davao' => [3000, 5000],
            ],
        ];

        foreach ($ratesByPlate as $plateNumber => $destinationRates) {
            $car = Car::where('plate_number', $plateNumber)->firstOrFail();

            CarRate::updateOrCreate(
                [
                    'car_id' => $car->id,
                    'destination_type' => 'System',
                    'duration_bracket' => 'Grace Period',
                ],
                ['amount' => 2],
            );

            CarRate::updateOrCreate(
                [
                    'car_id' => $car->id,
                    'destination_type' => 'System',
                    'duration_bracket' => 'Late Fee',
                ],
                ['amount' => 100],
            );

            foreach ($destinationRates as $destinationType => [$under12Hours, $twelveTo24Hours]) {
                foreach ([
                    'Under 12 Hours' => $under12Hours,
                    '12-24 Hours' => $twelveTo24Hours,
                ] as $durationBracket => $amount) {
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
