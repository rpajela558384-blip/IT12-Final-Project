<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('Booking Operations Report') }}</title>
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
    <h1>{{ __('Booking Operations Report') }}</h1>

    <table>
        <tbody>
            <tr>
                <th>{{ __('Most Booked Car') }}</th>
                <td>
                    @if ($mostBookedCar)
                        {{ $mostBookedCar->make }} {{ $mostBookedCar->model }} ({{ $mostBookedCar->plate_number }})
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
                <th>{{ __('Total Bookings') }}</th>
                <td>{{ number_format($totalBookings) }}</td>
            </tr>
            <tr>
                <th>{{ __('Report Period') }}</th>
                <td>{{ $startDate->format('M j, Y') }} – {{ $endDate->format('M j, Y') }}</td>
            </tr>
            <tr>
                <th>{{ __('Total Revenue') }}</th>
                <td>PHP {{ number_format($totalRevenue, 2) }}</td>
            </tr>
            <tr>
                <th>{{ __('Total Collected') }}</th>
                <td>PHP {{ number_format($totalCollected, 2) }}</td>
            </tr>
            <tr>
                <th>{{ __('Outstanding Balance') }}</th>
                <td>PHP {{ number_format($outstandingBalance, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <h2>{{ __('Bookings by Car') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('Car Make/Model') }}</th>
                <th>{{ __('Total Bookings') }}</th>
                <th>{{ __('Total Booking Hours') }}</th>
                <th>{{ __('Collected') }}</th>
                <th>{{ __('Outstanding') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bookingsByCar as $bookingSummary)
                <tr>
                    <td>{{ $bookingSummary->car->make }} {{ $bookingSummary->car->model }} ({{ $bookingSummary->car->plate_number }})</td>
                    <td>{{ number_format($bookingSummary->total_bookings) }}</td>
                    <td>{{ number_format($bookingSummary->total_booking_hours, 2) }}</td>
                    <td>PHP {{ number_format($bookingSummary->total_collected, 2) }}</td>
                    <td>PHP {{ number_format($bookingSummary->total_outstanding, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">{{ __('No finished bookings found.') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
            </tbody>
    </table>

    @if(!empty($pieChartImage))
        <h2>{{ __('Booking Status Breakdown') }}</h2>
        <div>
            <img src="{{ $pieChartImage }}" style="width: 300px;">
        </div>
    @endif

    @if(!empty($barChartImage))
        <h2>{{ __('Most Rented Cars') }}</h2>
        <div>
            <img src="{{ $barChartImage }}" style="width: 400px;">
        </div>
    @endif
</body>
</html>
