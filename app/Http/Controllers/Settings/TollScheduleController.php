<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\TollSchedule;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TollScheduleController extends Controller
{
    public function index()
    {
        $schedules = TollSchedule::orderBy('route_from')->orderBy('official_toll')->get();

        return Inertia::render('system/Settings/TollSchedules/Index', [
            'schedules'  => $schedules,
            'currencies' => TollSchedule::$currencies,
        ]);
    }

    public function create()
    {
        return Inertia::render('system/Settings/TollSchedules/Create', [
            'currencies' => TollSchedule::$currencies,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        TollSchedule::create($data);

        return redirect()->route('system.settings.toll-schedules.index')
            ->with('success', "Toll schedule for {$data['route_from']} → {$data['route_to']} added.");
    }

    public function edit(TollSchedule $tollSchedule)
    {
        return Inertia::render('system/Settings/TollSchedules/Edit', [
            'schedule'   => $tollSchedule,
            'currencies' => TollSchedule::$currencies,
        ]);
    }

    public function update(Request $request, TollSchedule $tollSchedule)
    {
        $tollSchedule->update($this->validated($request, $tollSchedule));

        return redirect()->route('system.settings.toll-schedules.index')
            ->with('success', "Toll schedule updated.");
    }

    public function destroy(TollSchedule $tollSchedule)
    {
        $tollSchedule->delete();

        return redirect()->route('system.settings.toll-schedules.index')
            ->with('success', "Toll schedule removed.");
    }

    private function validated(Request $request, ?TollSchedule $tollSchedule = null): array
    {
        return $request->validate([
            'route_from'    => 'required|string|max:100',
            'route_to'      => 'required|string|max:100|unique:toll_schedules,route_to,' . ($tollSchedule->id ?? 'NULL') . ',id,route_from,' . $request->input('route_from'),
            'official_toll' => 'required|numeric|min:0',
            'currency'      => 'required|string|max:10',
            'is_active'     => 'boolean',
            'notes'         => 'nullable|string',
        ]);
    }
}
