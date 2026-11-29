<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Car;
use App\Models\CarRate;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    public function run(): void
    {
        $cars = Car::all()->values();
        $users = User::whereIn('username', ['admin', 'hazel', 'paula'])->get();
        $customerNames = ['John Smith', 'Maria Santos', 'David Cruz', 'Sarah Johnson', 'Michael Tan', 'Anna Reyes'];
        $availableAt = $cars->mapWithKeys(fn (Car $car): array => [$car->id => now()->subDays(8)])->all();

        foreach (['Finished', 'Overdue', 'Ongoing', 'Upcoming'] as $status) {
            foreach (range(0, 4) as $index) {
                $car = match ($status) {
                    'Finished' => $cars[1],
                    'Overdue' => $cars[2],
                    'Ongoing' => $cars[$index < 3 ? $index : 1],
                    'Upcoming' => $cars[0],
                };
                $creator = $users->random();
                [$start, $end] = $this->datesFor($status, $index, $availableAt[$car->id]);
                $availableAt[$car->id] = $end->copy();
                $destinationType = fake()->randomElement(['Within Davao', 'Outside Davao']);
                $rentalType = fake()->randomElement(['Self-Drive', 'With Driver']);
                $hours = ($end->getTimestamp() - $start->getTimestamp()) / 3600;

                $lateCharge = match ($status) {
                    'Overdue' => $index < 2 ? fake()->randomFloat(2, 150, 600) : null,
                    'Finished' => $index < 2 ? fake()->randomFloat(2, 150, 600) : null,
                    default => null,
                };
                $isWaived = $status === 'Finished' && $index < 2;

                $booking = Booking::create([
                    'car_id' => $car->id,
                    'created_by' => $creator->id,
                    'waived_by' => $isWaived ? $users->random()->id : null,
                    'customer_name' => fake()->randomElement($customerNames),
                    'customer_contact' => fake()->numerify('09#########'),
                    'destination' => fake()->randomElement([
                        'Davao City',
                        'Samal Island',
                        'Tagum City',
                        'Panabo City',
                        'Mati City',
                    ]),
                    'destination_type' => $destinationType,
                    'start_datetime' => $start,
                    'end_datetime' => $end,
                    'rental_type' => $rentalType,
                    'driver_name' => $rentalType === 'With Driver' ? fake()->randomElement($customerNames) : null,
                    'status' => $status,
                    'base_rate' => $this->calculateRate($car, $destinationType, $hours),
                    'extra_charge_computed' => $lateCharge,
                    'is_waived' => $isWaived,
                    'actual_return_datetime' => $status === 'Finished' ? $end : null,
                ]);

            }
        }
    }

    /**
     * @return array{Carbon, Carbon}
     */
    private function datesFor(string $status, int $index, Carbon $availableAt): array
    {
        $now = now();

        return match ($status) {
            'Finished' => (function () use ($now, $index, $availableAt): array {
                $candidateStart = $now->copy()->subDays(7)->setTime(8, 0)->addHours($index * 4);
                $start = $this->laterOf($candidateStart, $availableAt->copy()->addHours(2));

                return [$start, $start->copy()->addHours(2)];
            })(),
            'Overdue' => (function () use ($now, $index, $availableAt): array {
                $candidateStart = $now->copy()->subHours(15)->addHours($index * 3);
                $start = $this->laterOf($candidateStart, $availableAt->copy()->addHours(2));

                return [$start, $start->copy()->addHour()];
            })(),
            'Ongoing' => (function () use ($now, $index, $availableAt): array {
                if ($index < 3) {
                    return [$now->copy(), $now->copy()->addHours(3)];
                }

                $start = $this->laterOf($now->copy()->addHours(5), $availableAt->copy()->addHours(2));

                return [$start, $start->copy()->addDays(fake()->numberBetween(3, 5))];
            })(),
            'Upcoming' => (function () use ($now, $index, $availableAt): array {
                $start = $this->laterOf($now->copy()->addDays(2), $availableAt->copy()->addHours(2));
                $durationDays = $index < 2 ? fake()->numberBetween(3, 5) : 1;

                return [$start, $start->copy()->addDays($durationDays)];
            })(),
            default => throw new \InvalidArgumentException("Unsupported booking status: {$status}"),
        };
    }

    private function laterOf(Carbon $left, Carbon $right): Carbon
    {
        return $left->greaterThan($right) ? $left : $right;
    }

    private function calculateRate(Car $car, string $destinationType, float $hours): float
    {
        if ($hours <= 24) {
            $bracket = $hours <= 12 ? 'Under 12 Hours' : '12-24 Hours';

            return (float) $this->rateFor($car, $destinationType, $bracket);
        }

        $fullDayBlocks = (int) floor($hours / 24);
        $remainingHours = fmod($hours, 24);
        $dayRate = (float) $this->rateFor($car, $destinationType, '12-24 Hours');
        $baseRate = $fullDayBlocks * $dayRate;

        if ($remainingHours > 0) {
            $bracket = $remainingHours <= 12 ? 'Under 12 Hours' : '12-24 Hours';
            $baseRate += (float) $this->rateFor($car, $destinationType, $bracket);
        }

        return $baseRate;
    }

    private function rateFor(Car $car, string $destinationType, string $durationBracket): string
    {
        return CarRate::where('car_id', $car->id)
            ->where('destination_type', $destinationType)
            ->where('duration_bracket', $durationBracket)
            ->value('amount');
    }
}
