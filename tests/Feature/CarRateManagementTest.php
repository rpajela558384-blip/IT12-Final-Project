<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\CarRate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarRateManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_add_and_update_rates_for_a_car(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $car = $this->createCar();

        $response = $this->actingAs($admin)->get(route('cars.rates', $car));

        $response->assertOk()
            ->assertSee('Manage Rates')
            ->assertSee('No rates configured for this car.')
            ->assertSee('Destination Type')
            ->assertSee('Duration Bracket')
            ->assertSee('Add Rate')
            ->assertSee('bg-indigo-600');

        $this->post(route('cars.rates.store', $car), [
            'destination_type' => 'Within Davao',
            'duration_bracket' => 'Under 12 Hours',
            'amount' => '1800.00',
        ])->assertRedirect(route('cars.rates', $car));

        $rate = CarRate::where('car_id', $car->id)->firstOrFail();
        $this->assertDatabaseHas('car_rates', [
            'id' => $rate->id,
            'car_id' => $car->id,
            'destination_type' => 'Within Davao',
            'duration_bracket' => 'Under 12 Hours',
            'amount' => 1800,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'Created Car Rate',
            'target_table' => 'car_rates',
            'target_id' => $rate->id,
        ]);

        $this->put(route('cars.rates.update', [$car, $rate]), [
            'destination_type' => 'Outside Davao',
            'duration_bracket' => '12-24 Hours',
            'amount' => '2750.00',
        ])->assertRedirect(route('cars.rates', $car));

        $this->assertDatabaseHas('car_rates', [
            'id' => $rate->id,
            'car_id' => $car->id,
            'destination_type' => 'Outside Davao',
            'duration_bracket' => '12-24 Hours',
            'amount' => 2750,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'Updated Car Rate',
            'target_table' => 'car_rates',
            'target_id' => $rate->id,
        ]);
    }

    public function test_rate_combinations_are_unique_per_car_and_staff_cannot_manage_rates(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $car = $this->createCar();

        $this->actingAs($admin)->post(route('cars.rates.store', $car), [
            'destination_type' => 'Within Davao',
            'duration_bracket' => 'Under 12 Hours',
            'amount' => '1800.00',
        ])->assertRedirect(route('cars.rates', $car));

        $this->post(route('cars.rates.store', $car), [
            'destination_type' => 'Within Davao',
            'duration_bracket' => 'Under 12 Hours',
            'amount' => '2000.00',
        ])->assertSessionHasErrors('duration_bracket');

        $staff = User::factory()->create(['role' => 'Staff']);
        $this->actingAs($staff)
            ->get(route('cars.rates', $car))
            ->assertForbidden();
    }

    private function createCar(): Car
    {
        return Car::create([
            'make' => 'Toyota',
            'model' => 'Corolla',
            'plate_number' => 'RATE-001',
            'transmission' => 'Automatic',
            'seats' => 5,
            'status' => 'Available',
            'is_disabled' => false,
        ]);
    }
}
