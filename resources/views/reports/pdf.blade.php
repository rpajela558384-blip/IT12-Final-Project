<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('Rental Operations Report') }}</title>
    <style>
        @page {
            margin: 28px;
        }

        body {
            color: #1f2937;
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
        }

        h1, h2 {
            margin: 0 0 12px;
        }

        h1 {
            font-size: 22px;
        }

        h2 {
            margin-top: 24px;
            font-size: 16px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 8px;
            border: 1px solid #d1d5db;
            text-align: left;
        }

        th {
            background: #f3f4f6;
        }
    </style>
</head>
<body>
    <h1>{{ __('Rental Operations Report') }}</h1>

    <table>
        <tbody>
            <tr>
                <th>{{ __('Most Rented Car') }}</th>
                <td>
                    @if ($mostRentedCar)
                        {{ $mostRentedCar->make }} {{ $mostRentedCar->model }} ({{ $mostRentedCar->plate_number }})
                    @else
                        {{ __('N/A') }}
                    @endif
                </td>
            </tr>
            <tr>
                <th>{{ __('Average Duration') }}</th>
                <td>{{ $averageDuration === null ? __('N/A') : number_format($averageDuration, 2).' '.__('hours') }}</td>
            </tr>
            <tr>
                <th>{{ __('Total Rentals') }}</th>
                <td>{{ number_format($totalRentals) }}</td>
            </tr>
        </tbody>
    </table>

    <h2>{{ __('Rentals by Car') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('Car Make/Model') }}</th>
                <th>{{ __('Total Rentals') }}</th>
                <th>{{ __('Total Hours Rented') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rentalsByCar as $rental)
                <tr>
                    <td>{{ $rental->car->make }} {{ $rental->car->model }} ({{ $rental->car->plate_number }})</td>
                    <td>{{ number_format($rental->total_rentals) }}</td>
                    <td>{{ number_format($rental->total_hours_rented, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3">{{ __('No finished rentals found.') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
