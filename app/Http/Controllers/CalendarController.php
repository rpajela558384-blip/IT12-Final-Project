<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Car;
use App\Models\CarUnavailability;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        Booking::updateStatuses();

        $validated = $request->validate([
            'month' => ['sometimes', 'integer', 'between:1,12'],
            'year' => ['sometimes', 'integer', 'between:1900,2100'],
            'car_id' => ['nullable', 'integer', 'exists:cars,id'],
        ]);
        $selectedCarId = $validated['car_id'] ?? null;
        $cars = Car::query()
            ->orderBy('make')
            ->orderBy('model')
            ->get();

        $today = now();
        $startOfMonth = Carbon::create(
            (int) ($validated['year'] ?? $today->year),
            (int) ($validated['month'] ?? $today->month),
            1,
        )->startOfDay();
        $daysInMonth = $startOfMonth->daysInMonth;
        $startDayOfWeek = $startOfMonth->dayOfWeek;
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $gridStart = $startOfMonth->copy()->subDays($startDayOfWeek);
        $gridEnd = $endOfMonth->copy()->addDays(6 - $endOfMonth->dayOfWeek);
        $weekCount = (int) ceil(($startDayOfWeek + $daysInMonth) / 7);

        $bookingsQuery = Booking::with('car')
            ->whereNotIn('status', ['Finished', 'Cancelled'])
            ->where('start_datetime', '<=', $gridEnd->copy()->endOfDay())
            ->where('end_datetime', '>=', $gridStart);
        $unavailabilitiesQuery = CarUnavailability::with('car')
            ->whereDate('start_date', '<=', $gridEnd->toDateString())
            ->whereDate('end_date', '>=', $gridStart->toDateString());

        if ($selectedCarId !== null) {
            $bookingsQuery->where('car_id', $selectedCarId);
            $unavailabilitiesQuery->where('car_id', $selectedCarId);
        }

        $bookings = $bookingsQuery->get();
        $unavailabilities = $unavailabilitiesQuery->get();

        $calendarItems = [];
        foreach ($bookings as $booking) {
            $startTime = Carbon::parse($booking->start_datetime);
            $endTime = Carbon::parse($booking->end_datetime);
            $calendarItems[] = [
                'id' => $booking->id,
                'type' => 'booking',
                'label' => $booking->car->model.' - '.$booking->customer_name,
                'title' => sprintf(
                    'Customer: %s | Car: %s %s | Time: %s - %s',
                    $booking->customer_name,
                    $booking->car->make,
                    $booking->car->model,
                    $startTime->format('M j, Y g:i A'),
                    $endTime->format('M j, Y g:i A'),
                ),
                'color' => match ($booking->status) {
                    'Upcoming' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-900',
                    'Ongoing' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-900',
                    'Overdue' => 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-900',
                    'Needs Attention' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-900',
                    default => 'bg-neutral-50 text-neutral-700 border-neutral-200 dark:bg-neutral-800 dark:text-neutral-300 dark:border-neutral-700',
                },
                'start_date' => $startTime->startOfDay(),
                'end_date' => $endTime->startOfDay(),
                'link' => route('bookings.show', $booking->id),
            ];
        }

        foreach ($unavailabilities as $unavailability) {
            $windowStart = Carbon::parse($unavailability->start_date)->startOfDay();
            $windowEnd = Carbon::parse($unavailability->end_date)->startOfDay();
            $startLabel = $windowStart->format('M j, Y');
            $endLabel = $windowEnd->format('M j, Y');
            $calendarItems[] = [
                'id' => $unavailability->id,
                'type' => 'unavailability',
                'label' => $unavailability->reason.' — '.$unavailability->car->make.' '.$unavailability->car->model,
                'title' => $unavailability->reason.' — '.$unavailability->car->make.' '.$unavailability->car->model
                    .' ('.$startLabel.' to '.$endLabel.')',
                'color' => 'border-dashed border-yellow-300 border-l-4 border-l-yellow-500 bg-yellow-50 text-yellow-800 dark:border-yellow-900/70 dark:border-l-yellow-500 dark:bg-yellow-950/60 dark:text-yellow-300',
                'start_date' => $windowStart,
                'end_date' => $windowEnd,
                'link' => null,
            ];
        }

        usort($calendarItems, function (array $left, array $right): int {
            $startOrder = $left['start_date']->getTimestamp() <=> $right['start_date']->getTimestamp();

            return $startOrder !== 0
                ? $startOrder
                : $right['end_date']->getTimestamp() <=> $left['end_date']->getTimestamp();
        });

        $calendarItemsByWeek = array_fill(0, $weekCount, []);
        foreach ($calendarItems as $item) {
            $itemStart = $item['start_date']->lt($gridStart) ? $gridStart->copy() : $item['start_date'];
            $itemEnd = $item['end_date']->gt($gridEnd) ? $gridEnd->copy() : $item['end_date'];
            $firstWeekIndex = intdiv((int) $gridStart->diffInDays($itemStart), 7);
            $lastWeekIndex = intdiv((int) $gridStart->diffInDays($itemEnd), 7);

            for ($weekIndex = $firstWeekIndex; $weekIndex <= $lastWeekIndex; $weekIndex++) {
                $weekStart = $gridStart->copy()->addDays($weekIndex * 7);
                $weekEnd = $weekStart->copy()->addDays(6);
                $segmentStart = $itemStart->gt($weekStart) ? $itemStart : $weekStart;
                $segmentEnd = $itemEnd->lt($weekEnd) ? $itemEnd : $weekEnd;
                $startCol = $segmentStart->dayOfWeek;
                $span = (int) $segmentStart->diffInDays($segmentEnd) + 1;
                $lane = 0;

                while (true) {
                    $laneOverlaps = false;
                    foreach ($calendarItemsByWeek[$weekIndex] as $placedItem) {
                        if (
                            $placedItem['lane'] === $lane
                            && $startCol < $placedItem['start_col'] + $placedItem['span']
                            && $placedItem['start_col'] < $startCol + $span
                        ) {
                            $laneOverlaps = true;
                            break;
                        }
                    }

                    if (! $laneOverlaps) {
                        break;
                    }

                    $lane++;
                }

                $calendarItemsByWeek[$weekIndex][] = [
                    'id' => $item['id'],
                    'type' => $item['type'],
                    'label' => $item['label'],
                    'title' => $item['title'],
                    'color' => $item['color'],
                    'week_index' => $weekIndex,
                    'start_col' => $startCol,
                    'span' => $span,
                    'lane' => $lane,
                    'link' => $item['link'],
                ];
            }
        }

        $previousMonth = $startOfMonth->copy()->subMonth();
        $nextMonth = $startOfMonth->copy()->addMonth();
        $monthLabel = $startOfMonth->format('F Y');

        return view('calendar.index', compact(
            'calendarItemsByWeek',
            'cars',
            'gridStart',
            'monthLabel',
            'nextMonth',
            'previousMonth',
            'selectedCarId',
            'startOfMonth',
            'today',
            'weekCount',
        ));
    }
}
