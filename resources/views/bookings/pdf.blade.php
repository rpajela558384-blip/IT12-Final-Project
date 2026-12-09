<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Booking Receipt #{{ $booking->id }}</title>
    <style>
        @page {
            margin: 40px;
        }

        body {
            color: #1f2937;
            font-family: DejaVu Sans, sans-serif;
            font-size: 14px;
            line-height: 1.5;
        }

        h1, h2, p {
            margin: 0;
        }

        .brand {
            color: #065f46;
            font-size: 22px;
            font-weight: bold;
        }

        .title {
            margin-top: 8px;
            color: #374151;
            font-size: 18px;
        }

        table {
            width: 100%;
            margin-top: 28px;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #d1d5db;
            text-align: left;
            vertical-align: top;
        }

        th {
            width: 32%;
            color: #4b5563;
            font-weight: bold;
        }

        .total th, .total td {
            border-bottom: 0;
            color: #065f46;
            font-size: 16px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <header>
        <p class="brand">NAIRUD Car Rental</p>
        <h1 class="title">Booking Receipt</h1>
    </header>

    <table>
        <tbody>
            <tr>
                <th>Booking ID</th>
                <td>#{{ $booking->id }}</td>
            </tr>
            <tr>
                <th>Customer Name</th>
                <td>{{ $booking->customer_name }}</td>
            </tr>
            <tr>
                <th>Contact</th>
                <td>{{ $booking->customer_contact }}</td>
            </tr>
            <tr>
                <th>Car</th>
                <td>{{ $booking->car->make }} {{ $booking->car->model }} ({{ $booking->car->plate_number }})</td>
            </tr>
            <tr>
                <th>Start Date</th>
                <td>{{ \Carbon\Carbon::parse($booking->start_datetime)->format('M j, Y g:i A') }}</td>
            </tr>
            <tr>
                <th>End Date</th>
                <td>{{ \Carbon\Carbon::parse($booking->end_datetime)->format('M j, Y g:i A') }}</td>
            </tr>
            <tr class="total">
                <th>Total Price</th>
                <td>PHP {{ number_format($totalPrice, 2) }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
