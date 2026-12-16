<div>
    <x-input-label for="make" :value="__('Make')" />
    <x-text-input id="make" name="make" type="text" class="mt-1 block w-full" :value="old('make', $car->make ?? '')" required autofocus />
    <x-input-error :messages="$errors->get('make')" class="mt-2" />
</div>

<div>
    <x-input-label for="model" :value="__('Model')" />
    <x-text-input id="model" name="model" type="text" class="mt-1 block w-full" :value="old('model', $car->model ?? '')" required />
    <x-input-error :messages="$errors->get('model')" class="mt-2" />
</div>

<div>
    <x-input-label for="plate_number" :value="__('Plate Number')" />
    <x-text-input id="plate_number" name="plate_number" type="text" class="mt-1 block w-full" :value="old('plate_number', $car->plate_number ?? '')" required />
    <x-input-error :messages="$errors->get('plate_number')" class="mt-2" />
</div>

<div>
    <x-input-label for="transmission" :value="__('Transmission')" />
    <select id="transmission" name="transmission" class="mt-1 block w-full rounded-md border-slate-300 dark:border-slate-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
        <option value="">{{ __('Select transmission') }}</option>
        @foreach (['Automatic', 'Manual'] as $transmission)
            <option value="{{ $transmission }}" @selected(old('transmission', $car->transmission ?? '') === $transmission)>
                {{ __($transmission) }}
            </option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('transmission')" class="mt-2" />
</div>

<div>
    <x-input-label for="seats" :value="__('Seats')" />
    <x-text-input id="seats" name="seats" type="number" min="1" max="18" class="mt-1 block w-full" :value="old('seats', $car->seats ?? '')" required />
    <x-input-error :messages="$errors->get('seats')" class="mt-2" />
</div>

<div>
    <x-input-label for="fuel_type" :value="__('Fuel Type')" />
    <select id="fuel_type" name="fuel_type" class="mt-1 block w-full rounded-md border-slate-300 dark:border-slate-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
        <option value="">{{ __('Select fuel type') }}</option>
        @foreach (['Gasoline', 'Diesel', 'Hybrid', 'Electric'] as $fuelType)
            <option value="{{ $fuelType }}" @selected(old('fuel_type', $car->fuel_type ?? 'Gasoline') === $fuelType)>
                {{ __($fuelType) }}
            </option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('fuel_type')" class="mt-2" />
</div>

<div>
    <x-input-label for="year" :value="__('Year')" />
    <x-text-input id="year" name="year" type="number" min="1990" max="2030" class="mt-1 block w-full" :value="old('year', $car->year ?? '')" />
    <x-input-error :messages="$errors->get('year')" class="mt-2" />
</div>

<div>
    <x-input-label for="color" :value="__('Color')" />
    <x-text-input id="color" name="color" type="text" maxlength="50" class="mt-1 block w-full" :value="old('color', $car->color ?? '')" />
    <x-input-error :messages="$errors->get('color')" class="mt-2" />
</div>

<div>
    <x-input-label for="insurance_expiry" :value="__('Insurance Expiry')" />
    <x-text-input id="insurance_expiry" name="insurance_expiry" type="date" class="mt-1 block w-full" :value="old('insurance_expiry', isset($car->insurance_expiry) ? $car->insurance_expiry->format('Y-m-d') : '')" />
    <x-input-error :messages="$errors->get('insurance_expiry')" class="mt-2" />
</div>

<div>
    <x-input-label for="registration_expiry" :value="__('Registration Expiry')" />
    <x-text-input id="registration_expiry" name="registration_expiry" type="date" class="mt-1 block w-full" :value="old('registration_expiry', isset($car->registration_expiry) ? $car->registration_expiry->format('Y-m-d') : '')" />
    <x-input-error :messages="$errors->get('registration_expiry')" class="mt-2" />
</div>
