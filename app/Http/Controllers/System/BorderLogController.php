<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\BorderLog;
use App\Models\CompanySetting;
use App\Models\Permit;
use App\Models\TollSchedule;
use App\Models\Trip;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * The border log the Toll & Border report (13 Nov 2026, section 6 action 5)
 * asks for: arrival time, time the permit was received, amount paid, officer
 * name, and whether the driver was sent back to wait. Each entry is checked
 * against the official toll schedule so overcharges and border-return
 * incidents can be reviewed and reported monthly (section 6 action 8).
 */
class BorderLogController extends Controller
{
    public function index(Request $request)
    {
        $start = $request->filled('start_date') ? $request->date('start_date') : now()->startOfMonth();
        $end   = $request->filled('end_date') ? $request->date('end_date') : now()->endOfMonth();

        // Whitelist columns on each relation — Trip and Permit carry financial/
        // internal fields (costs, notes, created_by…) that this screen never
        // shows and that would otherwise ride along in the page's JSON props.
        $query = BorderLog::with([
                'trip:id,trip_number,route_from,route_to',
                'tollSchedule:id,route_from,route_to',
                'permit:id,permit_number,permit_type',
            ])
            ->whereBetween('arrived_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->latest('arrived_at');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('vehicle_plate', 'like', "%{$s}%")
                  ->orWhere('officer_name', 'like', "%{$s}%")
                  ->orWhere('border_name', 'like', "%{$s}%");
            });
        }

        if ($request->boolean('returned_only')) {
            $query->where('returned_to_border', true);
        }

        $logs = $query->paginate(20)->withQueryString();

        $statsQuery = BorderLog::whereBetween('arrived_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()]);
        $idleDayCost = CompanySetting::get()->border_idle_day_cost;
        $totalDelayDays = (float) (clone $statsQuery)->sum('delay_days');
        $stats = [
            'count'                => $statsQuery->count(),
            'total_official'       => (float) $statsQuery->sum('official_amount'),
            'total_paid'           => (float) $statsQuery->sum('amount_paid'),
            'total_overcharge'     => (float) $statsQuery->sum('overcharge_amount'),
            'returned_count'       => (clone $statsQuery)->where('returned_to_border', true)->count(),
            'total_delay_days'     => $totalDelayDays,
            'idle_day_cost'        => $idleDayCost !== null ? (float) $idleDayCost : null,
            'estimated_delay_cost' => $idleDayCost !== null ? $totalDelayDays * (float) $idleDayCost : null,
        ];

        return Inertia::render('system/BorderLogs/Index', [
            'logs'    => $logs,
            'stats'   => $stats,
            'filters' => $request->only(['search', 'returned_only', 'start_date', 'end_date']),
            'period'  => ['start' => $start->toDateString(), 'end' => $end->toDateString()],
        ]);
    }

    public function create(Request $request)
    {
        return Inertia::render('system/BorderLogs/Create', [
            'tollSchedules' => TollSchedule::where('is_active', true)->orderBy('route_to')->get(),
            'trips'         => Trip::latest()->limit(200)->get(['id', 'trip_number', 'route_from', 'route_to', 'vehicle_plate']),
            'permits'       => Permit::latest()->limit(200)->get(['id', 'permit_number', 'permit_type', 'vehicle_plate', 'trip_id']),
            'vehicles'      => Vehicle::whereNotIn('status', ['retired'])->orderBy('plate')->get(['id', 'plate']),
            'prefillTripId' => $request->trip_id,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $log = BorderLog::create($data);

        return redirect()->route('system.border-logs.index')
            ->with('success', "Border log for {$log->vehicle_plate} saved.");
    }

    public function edit(BorderLog $borderLog)
    {
        return Inertia::render('system/BorderLogs/Edit', [
            'log'           => $borderLog,
            'tollSchedules' => TollSchedule::where('is_active', true)->orderBy('route_to')->get(),
            'trips'         => Trip::latest()->limit(200)->get(['id', 'trip_number', 'route_from', 'route_to', 'vehicle_plate']),
            'permits'       => Permit::latest()->limit(200)->get(['id', 'permit_number', 'permit_type', 'vehicle_plate', 'trip_id']),
            'vehicles'      => Vehicle::whereNotIn('status', ['retired'])->orderBy('plate')->get(['id', 'plate']),
        ]);
    }

    public function update(Request $request, BorderLog $borderLog)
    {
        $borderLog->update($this->validated($request));

        return redirect()->route('system.border-logs.index')
            ->with('success', "Border log updated.");
    }

    public function destroy(BorderLog $borderLog)
    {
        $borderLog->delete();

        return redirect()->route('system.border-logs.index')
            ->with('success', "Border log removed.");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'trip_id'             => 'nullable|exists:trips,id',
            'permit_id'           => 'nullable|exists:permits,id',
            'toll_schedule_id'    => 'nullable|exists:toll_schedules,id',
            'vehicle_plate'       => 'required|string|max:20',
            'border_name'         => 'required|string|max:100',
            'officer_name'        => 'nullable|string|max:100',
            'arrived_at'          => 'required|date',
            'permit_received_at' => 'nullable|date|after_or_equal:arrived_at',
            'official_amount'     => 'required|numeric|min:0',
            'amount_paid'         => 'required|numeric|min:0',
            'currency'            => 'required|string|max:10',
            'returned_to_border'  => 'boolean',
            'return_reason'       => 'nullable|string|required_if:returned_to_border,true',
            'delay_days'          => 'nullable|numeric|min:0',
            'notes'               => 'nullable|string',
        ]);
    }
}
