<?php

namespace App\Console\Commands;

use App\Models\Driver;
use App\Models\VehicleInspection;
use App\Services\FcmService;
use Illuminate\Console\Command;

class SendInspectionReminders extends Command
{
    protected $signature = 'inspections:remind {type}';

    protected $description = 'Reminds on-duty drivers who have not yet submitted the given window\'s vehicle inspection today.';

    // inspection_type => Swahili window name, used in the reminder text.
    private const WINDOW_NAMES = [
        'pre_trip'  => 'asubuhi',
        'periodic'  => 'mchana',
        'post_trip' => 'jioni',
    ];

    public function handle(FcmService $fcm): int
    {
        $type = $this->argument('type');

        if (! array_key_exists($type, self::WINDOW_NAMES)) {
            $this->error("Invalid inspection type \"{$type}\". Expected one of: " . implode(', ', array_keys(self::WINDOW_NAMES)));
            return self::FAILURE;
        }

        $window = self::WINDOW_NAMES[$type];

        $drivers = Driver::whereIn('status', ['active', 'idle'])
            ->with('user:id,fcm_token')
            ->get()
            ->filter(fn (Driver $d) => filled($d->user?->fcm_token));

        $sent = 0;

        foreach ($drivers as $driver) {
            $alreadyDone = VehicleInspection::where('driver_id', $driver->id)
                ->where('inspection_type', $type)
                ->whereDate('inspected_at', today())
                ->exists();

            if ($alreadyDone) {
                continue;
            }

            $fcm->sendToToken(
                $driver->user->fcm_token,
                'Ukaguzi wa Gari',
                "Bado hujafanya ukaguzi wa {$window} wa gari lako. Tafadhali kamilisha sasa.",
                ['type' => 'inspection_reminder', 'inspection_type' => $type],
            );
            $sent++;
        }

        $this->info("Sent {$sent} inspection reminder(s) for the {$window} window.");
        return self::SUCCESS;
    }
}
