<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class InspectionAlertController extends Controller
{
    public function index()
    {
        return Inertia::render('system/Settings/InspectionAlerts/Index', [
            'users' => User::whereDoesntHave('driver')
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'notify_inspection_reports']),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'user_ids'   => ['present', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        User::whereDoesntHave('driver')->update(['notify_inspection_reports' => false]);
        User::whereIn('id', $data['user_ids'])->update(['notify_inspection_reports' => true]);

        return back()->with('success', 'Inspection alert recipients updated.');
    }
}
