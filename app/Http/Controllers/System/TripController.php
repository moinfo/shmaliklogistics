<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\TripExpenseLine;
use App\Models\Trip;
use App\Models\Vehicle;
use App\Models\CompanySetting;
use App\Services\FcmService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TripController extends Controller
{
    public function index(Request $request)
    {
        $query = Trip::query()->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('trip_number', 'like', "%{$s}%")
                  ->orWhere('route_from', 'like', "%{$s}%")
                  ->orWhere('route_to', 'like', "%{$s}%")
                  ->orWhere('driver_name', 'like', "%{$s}%")
                  ->orWhere('vehicle_plate', 'like', "%{$s}%");
            });
        }

        $trips = $query->paginate(15)->withQueryString();

        // Append computed attributes for each trip
        $trips->getCollection()->transform(function (Trip $t) {
            $t->append(['total_costs', 'profit']);
            return $t;
        });

        // Summary stats
        $stats = [
            'total'      => Trip::count(),
            'active'     => Trip::whereIn('status', ['loading', 'in_transit', 'at_border'])->count(),
            'completed'  => Trip::where('status', 'completed')->count(),
            'cancelled'  => Trip::where('status', 'cancelled')->count(),
            'month_revenue' => Trip::whereMonth('departure_date', now()->month)
                ->whereYear('departure_date', now()->year)
                ->sum('freight_amount'),
        ];

        return Inertia::render('system/Trips/Index', [
            'trips'    => $trips,
            'stats'    => $stats,
            'statuses' => Trip::$statuses,
            'filters'  => $request->only(['status', 'search']),
        ]);
    }

    public function create()
    {
        return Inertia::render('system/Trips/Create', [
            'statuses'   => Trip::$statuses,
            'nextNumber' => Trip::nextNumber(),
            'drivers'    => self::driverOptions(),
            'vehicles'   => self::vehicleOptions(),
        ]);
    }

    private static function driverOptions()
    {
        return Driver::whereIn('status', ['active', 'on_trip'])
            ->with('vehicle:id,plate,make,model_name')
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'status']);
    }

    private static function vehicleOptions()
    {
        return Vehicle::whereNotIn('status', ['maintenance', 'retired'])
            ->with('driver:id,name,phone')
            ->orderBy('plate')
            ->get(['id', 'plate', 'make', 'model_name', 'type', 'driver_id']);
    }

    public function store(Request $request)
    {
        $data = $this->validateTrip($request);
        $this->syncLegacyFields($data);

        $data['trip_number'] = Trip::nextNumber();
        $data['created_by']  = $request->user()->id;

        $trip = Trip::create($data);

        $this->notifyDriverOfTrip($trip);

        return redirect()->route('system.trips.show', $trip)
            ->with('success', "Trip {$trip->trip_number} created successfully.");
    }

    // Pushes to the assigned driver's phone when a trip is created for them,
    // or re-assigned to a different driver. Never blocks the save on failure.
    private function notifyDriverOfTrip(Trip $trip, ?int $previousDriverId = null): void
    {
        if (! $trip->driver_id || $trip->driver_id === $previousDriverId) {
            return;
        }

        $fcmToken = $trip->driver?->user?->fcm_token;
        if (! $fcmToken) {
            return;
        }

        app(FcmService::class)->sendToToken(
            $fcmToken,
            'Trip Mpya Imepangwa',
            "Umepangiwa safari {$trip->trip_number}: {$trip->route_from} \u{2192} {$trip->route_to}",
            ['type' => 'trip_assigned', 'trip_id' => (string) $trip->id],
        );
    }

    private function validateTrip(Request $request): array
    {
        return $request->validate([
            'status'             => 'required|in:' . implode(',', array_keys(Trip::$statuses)),
            'route_from'         => 'required|string|max:100',
            'route_to'           => 'required|string|max:100',
            'departure_date'     => 'required|date',
            'arrival_date'       => 'nullable|date|after_or_equal:departure_date',
            'driver_id'          => 'nullable|exists:drivers,id',
            'vehicle_id'         => 'nullable|exists:vehicles,id',
            'driver_name'        => 'required|string|max:100',
            'vehicle_plate'      => 'required|string|max:20',
            'cargo_description'  => 'nullable|string|max:200',
            'container_number'   => 'nullable|string|max:20',
            'cargo_weight_tons'  => 'nullable|numeric|min:0',
            'freight_amount'     => 'required|numeric|min:0',
            'invoice_usd'        => 'nullable|numeric|min:0',
            'exchange_rate'      => 'nullable|numeric|min:0',
            'invoice_tzs'        => 'nullable|numeric|min:0',
            'fuel_cost'          => 'required|numeric|min:0',
            'driver_allowance'   => 'required|numeric|min:0',
            'border_costs'       => 'required|numeric|min:0',
            'road_fines'         => 'nullable|numeric|min:0',
            'guard_fees'         => 'nullable|numeric|min:0',
            'other_costs'        => 'required|numeric|min:0',
            'notes'              => 'nullable|string',
        ]);
    }

    // Keep FK and legacy plain-text columns in sync. Form may submit either
    // driver_id/vehicle_id (preferred) or driver_name/vehicle_plate (legacy)
    // — fill in whichever side is missing.
    private function syncLegacyFields(array &$data): void
    {
        if (!empty($data['driver_id'])) {
            $driver = Driver::find($data['driver_id']);
            if ($driver) $data['driver_name'] = $driver->name;
        } elseif (!empty($data['driver_name'])) {
            $driver = Driver::where('name', $data['driver_name'])->first();
            if ($driver) $data['driver_id'] = $driver->id;
        }

        if (!empty($data['vehicle_id'])) {
            $vehicle = Vehicle::find($data['vehicle_id']);
            if ($vehicle) $data['vehicle_plate'] = $vehicle->plate;
        } elseif (!empty($data['vehicle_plate'])) {
            $vehicle = Vehicle::where('plate', $data['vehicle_plate'])->first();
            if ($vehicle) $data['vehicle_id'] = $vehicle->id;
        }
    }

    public function show(Trip $trip)
    {
        $trip->load(['driver:id,name,phone,photo_path', 'vehicle:id,plate,make,model_name,type']);
        $trip->append(['total_costs', 'profit']);

        $expenses = Expense::where('trip_id', $trip->id)
            ->orderBy('expense_date')
            ->get();

        $expenseLines = TripExpenseLine::where('trip_id', $trip->id)
            ->orderBy('sort_order')->orderBy('id')->get();

        return Inertia::render('system/Trips/Show', [
            'trip'                  => $trip,
            'statuses'              => Trip::$statuses,
            'expenses'              => $expenses,
            'expenseCategories'     => Expense::$categories,
            'expenseLines'          => $expenseLines,
            'expenseLineCategories' => TripExpenseLine::$categories,
            'expenseLineCurrencies' => TripExpenseLine::$currencies,
            'company'               => CompanySetting::get(),
        ]);
    }

    public function edit(Trip $trip)
    {
        return Inertia::render('system/Trips/Edit', [
            'trip'     => $trip,
            'statuses' => Trip::$statuses,
            'drivers'  => self::driverOptions(),
            'vehicles' => self::vehicleOptions(),
        ]);
    }

    public function update(Request $request, Trip $trip)
    {
        $data = $this->validateTrip($request);
        $this->syncLegacyFields($data);

        $previousDriverId = $trip->driver_id;
        $trip->update($data);
        $this->notifyDriverOfTrip($trip, $previousDriverId);

        return redirect()->route('system.trips.show', $trip)
            ->with('success', "Trip {$trip->trip_number} updated successfully.");
    }

    public function destroy(Trip $trip)
    {
        $trip->delete();

        return redirect()->route('system.trips.index')
            ->with('success', "Trip {$trip->trip_number} deleted.");
    }

    public function updateStatus(Request $request, Trip $trip)
    {
        $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(Trip::$statuses)),
        ]);

        $trip->update(['status' => $request->status]);

        return back()->with('success', 'Status updated.');
    }
}
