<?php

namespace App\Http\Controllers;

use App\Models\MeterReading;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MeterReadingController extends Controller
{
    public function index(Request $request): View
    {
        $billingMonth = $request->string('month')->toString() ?: now()->format('Y-m');

        $rooms = Room::with([
            'building',
            'activeContract.tenant',
            'meterReadings' => fn ($q) => $q->orderByDesc('billing_month'),
        ])
            ->where('status', 'occupied')
            ->orderBy('building_id')
            ->orderBy('floor')
            ->orderBy('room_number')
            ->get()
            ->map(function (Room $room) use ($billingMonth) {
                $current = $room->meterReadings->firstWhere('billing_month', $billingMonth);
                $previous = $room->meterReadings
                    ->filter(fn ($r) => $r->billing_month < $billingMonth)
                    ->first();

                $room->current_reading = $current;
                $room->suggested_prev_electricity = $current?->prev_electricity ?? $previous?->curr_electricity ?? 0;
                $room->suggested_prev_water = $current?->prev_water ?? $previous?->curr_water ?? 0;

                return $room;
            });

        return view('meters.index', compact('rooms', 'billingMonth'));
    }

    public function storeBulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'billing_month' => ['required', 'date_format:Y-m'],
            'reading_date' => ['required', 'date'],
            'readings' => ['required', 'array'],
            'readings.*.room_id' => ['required', 'exists:rooms,id'],
            'readings.*.prev_electricity' => ['required', 'numeric', 'min:0'],
            'readings.*.curr_electricity' => ['required', 'numeric', 'min:0'],
            'readings.*.prev_water' => ['required', 'numeric', 'min:0'],
            'readings.*.curr_water' => ['required', 'numeric', 'min:0'],
        ]);

        $saved = 0;
        $errors = [];

        DB::transaction(function () use ($validated, &$saved, &$errors) {
            foreach ($validated['readings'] as $row) {
                $prevE = (float) $row['prev_electricity'];
                $currE = (float) $row['curr_electricity'];
                $prevW = (float) $row['prev_water'];
                $currW = (float) $row['curr_water'];

                $room = Room::with(['building', 'activeContract'])->find($row['room_id']);
                if (! $room) {
                    continue;
                }

                if ($currE < $prevE || $currW < $prevW) {
                    $errors[] = "បន្ទប់ {$room->full_label}: លេខកុងទ័រថ្មីមិនអាចតូចជាងលេខចាស់បានទេ។";
                    continue;
                }

                MeterReading::updateOrCreate(
                    ['room_id' => $room->id, 'billing_month' => $validated['billing_month']],
                    [
                        'contract_id' => $room->activeContract?->id,
                        'reading_date' => $validated['reading_date'],
                        'prev_electricity' => $prevE,
                        'curr_electricity' => $currE,
                        'prev_water' => $prevW,
                        'curr_water' => $currW,
                        'recorded_by' => auth()->id(),
                    ]
                );

                $saved++;
            }
        });

        if (! empty($errors)) {
            return back()->with('error', implode(' ', $errors))
                ->with('success', $saved > 0 ? "បានរក្សាទុកកុងទ័រចំនួន {$saved} បន្ទប់។" : null);
        }

        return redirect()->route('meters.index', ['month' => $validated['billing_month']])
            ->with('success', "បានរក្សាទុកលេខកុងទ័រចំនួន {$saved} បន្ទប់ដោយជោគជ័យ។");
    }
}
