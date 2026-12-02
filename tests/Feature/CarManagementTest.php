<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_enabled_and_disabled_cars_without_a_disabled_filter(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $enabledCar = $this->createCar(['make' => 'Visible Make']);
        $disabledCar = $this->createCar([
            'make' => 'Disabled Make',
            'plate_number' => 'DISABLED-1',
            'is_disabled' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('cars.index'));

        $response->assertOk()
            ->assertSee($enabledCar->make)
            ->assertSee($disabledCar->make)
            ->assertSee($disabledCar->plate_number)
            ->assertSee('Add New Car')
            ->assertSee(route('cars.create'))
            ->assertDontSee('Show Disabled Cars')
            ->assertDontSee('Hide Disabled Cars')
            ->assertSee('Manage Rates')
            ->assertSee(route('cars.rates', $enabledCar))
            ->assertSee('bg-indigo-600')
            ->assertSee('Edit')
            ->assertSee('Disable')
            ->assertSee('bg-red-600')
            ->assertSee("document.querySelector('#search-input')", false);

        $pageContent = $response->getContent();
        $buttonPosition = strpos($pageContent, 'Add New Car');
        $tablePosition = strpos($pageContent, '<table');
        $this->assertNotFalse($buttonPosition);
        $this->assertNotFalse($tablePosition);
        $this->assertLessThan($tablePosition, $buttonPosition);

        $this->get(route('cars.create'))
            ->assertOk()
            ->assertSee('Plate Number')
            ->assertSee('Automatic')
            ->assertSee('bg-indigo-600');

        $this->get(route('cars.edit', $enabledCar))
            ->assertOk()
            ->assertSee('Edit Car')
            ->assertSee($enabledCar->plate_number)
            ->assertSee('Car Status')
            ->assertSee('Unavailable Reason')
            ->assertSee('bg-indigo-600');
    }

    public function test_car_list_orders_enabled_first_then_available_status_first(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $enabledUnavailable = $this->createCar([
            'plate_number' => 'ENABLED-UNAVAILABLE',
            'status' => 'Unavailable',
        ]);
        $disabledAvailable = $this->createCar([
            'plate_number' => 'DISABLED-AVAILABLE',
            'is_disabled' => true,
        ]);
        $enabledAvailable = $this->createCar(['plate_number' => 'ENABLED-AVAILABLE']);
        $disabledUnavailable = $this->createCar([
            'plate_number' => 'DISABLED-UNAVAILABLE',
            'is_disabled' => true,
            'status' => 'Unavailable',
        ]);

        $this->actingAs($admin)
            ->get(route('cars.index'))
            ->assertViewHas('cars', fn ($cars): bool => $cars->pluck('id')->all() === [
                $enabledAvailable->id,
                $enabledUnavailable->id,
                $disabledAvailable->id,
                $disabledUnavailable->id,
            ]);
    }

    public function test_admin_can_add_a_car_with_available_status(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);

        $response = $this->actingAs($admin)->post(route('cars.store'), [
            'make' => 'Toyota',
            'model' => 'Corolla',
            'plate_number' => 'ABC-123',
            'transmission' => 'Automatic',
            'seats' => 5,
        ]);

        $response->assertRedirect(route('cars.index'));
        $this->assertDatabaseHas('cars', [
            'plate_number' => 'ABC-123',
            'status' => 'Available',
            'is_disabled' => false,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'Created Car',
            'target_table' => 'cars',
            'target_id' => Car::where('plate_number', 'ABC-123')->value('id'),
            'details' => 'Created car Toyota Corolla (Plate: ABC-123).',
        ]);
    }

    public function test_admin_car_search_is_client_side_for_make_model_and_plate_number(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $this->createCar([
            'make' => 'Toyota',
            'model' => 'Corolla',
            'plate_number' => 'SEARCH-TOYOTA',
        ]);
        $this->createCar([
            'make' => 'Honda',
            'model' => 'Civic',
            'plate_number' => 'SEARCH-HONDA',
        ]);

        $this->actingAs($admin)
            ->get(route('cars.index', ['search' => 'Toyota']))
            ->assertOk()
            ->assertSee('SEARCH-TOYOTA')
            ->assertSee('SEARCH-HONDA')
            ->assertSee('value="Toyota"', false);

        $this->get(route('cars.index', ['search' => 'Civic']))
            ->assertOk()
            ->assertSee('SEARCH-HONDA')
            ->assertSee('SEARCH-TOYOTA')
            ->assertSee('value="Civic"', false);

        $this->get(route('cars.index', ['search' => 'SEARCH-HONDA']))
            ->assertOk()
            ->assertSee('Honda')
            ->assertSee('Toyota')
            ->assertSee('carSearch.addEventListener(\'input\'', false);
    }

    public function test_car_list_is_paginated_by_ten_and_keeps_navigation_links(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);

        foreach (range(1, 11) as $number) {
            $this->createCar([
                'make' => 'Make '.$number,
                'plate_number' => 'PAGED-'.$number,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('cars.index'))
            ->assertOk()
            ->assertSee('page=2', false)
            ->assertViewHas('cars', fn ($cars): bool => $cars->count() === 10
                && $cars->hasMorePages());
    }

    public function test_admin_can_edit_and_disable_a_car_without_deleting_it(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $car = $this->createCar();

        $response = $this->actingAs($admin)->put(route('cars.update', $car), [
            'make' => 'Honda',
            'model' => 'Civic',
            'plate_number' => $car->plate_number,
            'transmission' => 'Manual',
            'seats' => 4,
            'status' => 'Unavailable',
            'unavailable_reason' => 'Maintenance',
        ]);

        $response->assertRedirect(route('cars.index'));
        $this->assertDatabaseHas('cars', [
            'id' => $car->id,
            'make' => 'Honda',
            'model' => 'Civic',
            'status' => 'Unavailable',
            'unavailable_reason' => 'Maintenance',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'Updated Car',
            'target_table' => 'cars',
            'target_id' => $car->id,
        ]);

        $response = $this->delete(route('cars.destroy', $car));

        $response->assertRedirect(route('cars.index'));
        $this->assertDatabaseHas('cars', [
            'id' => $car->id,
            'is_disabled' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'Disabled Car',
            'target_table' => 'cars',
            'target_id' => $car->id,
            'details' => 'Disabled car Honda Civic (Plate: ABC-123).',
        ]);
        $this->assertDatabaseCount('cars', 1);
    }

    public function test_admin_can_list_and_enable_disabled_cars_without_a_filter_toggle(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $disabledCar = $this->createCar([
            'plate_number' => 'DISABLED-ENABLE',
            'is_disabled' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('cars.index'))
            ->assertOk()
            ->assertSee($disabledCar->plate_number)
            ->assertDontSee('Show Disabled Cars')
            ->assertDontSee('Hide Disabled Cars')
            ->assertSee('Enable')
            ->assertSee(route('cars.enable', $disabledCar));

        $this->patch(route('cars.enable', $disabledCar))
            ->assertRedirect(route('cars.index'))
            ->assertSessionHas('success', 'Car enabled successfully.');

        $this->assertDatabaseHas('cars', [
            'id' => $disabledCar->id,
            'is_disabled' => false,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'Enabled Car',
            'target_table' => 'cars',
            'target_id' => $disabledCar->id,
        ]);
    }

    public function test_admin_cannot_mark_a_car_unavailable_with_any_active_booking(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);

        foreach (['Upcoming', 'Ongoing', 'Overdue'] as $status) {
            $car = $this->createCar(['plate_number' => 'ACTIVE-'.$status]);
            Booking::create([
                'car_id' => $car->id,
                'created_by' => $admin->id,
                'customer_name' => 'Active Customer',
                'customer_contact' => '555-1234',
                'destination_type' => 'Within Davao',
                'start_datetime' => now()->subHour(),
                'end_datetime' => now()->addHour(),
                'rental_type' => 'Self-Drive',
                'status' => $status,
                'base_rate' => 1500,
            ]);

            $this->actingAs($admin)
                ->put(route('cars.update', $car), [
                    'make' => $car->make,
                    'model' => $car->model,
                    'plate_number' => $car->plate_number,
                    'transmission' => $car->transmission,
                    'seats' => $car->seats,
                    'status' => 'Unavailable',
                    'unavailable_reason' => 'Maintenance',
                ])
                ->assertSessionHasErrors('status');

            $this->assertDatabaseHas('cars', [
                'id' => $car->id,
                'status' => 'Available',
                'unavailable_reason' => null,
            ]);
        }
    }

    public function test_admin_cannot_disable_a_car_with_active_bookings(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);

        foreach (['Upcoming', 'Ongoing', 'Overdue'] as $status) {
            $car = $this->createCar(['plate_number' => 'CANNOT-DISABLE-'.$status]);
            Booking::create([
                'car_id' => $car->id,
                'created_by' => $admin->id,
                'customer_name' => 'Active Customer',
                'customer_contact' => '555-1234',
                'destination_type' => 'Within Davao',
                'start_datetime' => now()->subHour(),
                'end_datetime' => now()->addHour(),
                'rental_type' => 'Self-Drive',
                'status' => $status,
                'base_rate' => 1500,
            ]);

            $this->actingAs($admin)
                ->from(route('cars.index'))
                ->delete(route('cars.destroy', $car))
                ->assertRedirect(route('cars.index'))
                ->assertSessionHasErrors('car');

            $this->assertDatabaseHas('cars', [
                'id' => $car->id,
                'is_disabled' => false,
            ]);
        }
    }

    public function test_staff_cannot_access_car_management_routes(): void
    {
        $staff = User::factory()->create(['role' => 'Staff']);

        $this->actingAs($staff)
            ->get(route('cars.index'))
            ->assertForbidden();
    }

    private function createCar(array $attributes = []): Car
    {
        return Car::create(array_merge([
            'make' => 'Nissan',
            'model' => 'Navara',
            'plate_number' => 'ABC-123',
            'transmission' => 'Automatic',
            'seats' => 5,
            'status' => 'Available',
            'is_disabled' => false,
        ], $attributes));
    }
}
