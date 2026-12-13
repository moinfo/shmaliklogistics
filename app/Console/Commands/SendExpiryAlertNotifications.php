<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AlertService;
use App\Services\FcmService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class SendExpiryAlertNotifications extends Command
{
    protected $signature = 'notifications:expiry-alerts';

    protected $description = 'Push expiry alerts (licences, visas, permits, vehicle docs, overdue invoices) to staff holding the relevant permission; skips low-urgency "notice" items.';

    // Maps an AlertService alert 'type' to the permission that already gates
    // that module's listing in routes/api.php — there's no dedicated
    // documents.view/maintenance.view category inside AlertService itself.
    private const TYPE_PERMISSIONS = [
        'licence' => 'drivers.view',
        'visa'    => 'drivers.view',
        'permit'  => 'permits.view',
        'vehicle' => 'fleet.view',
        'invoice' => 'billing_invoices.view',
        'gps'     => 'fleet.view',
        'compliance' => 'compliance.view',
    ];

    public function handle(FcmService $fcm): int
    {
        // expired + critical + warning; drop "notice" (days > 30) to avoid noise,
        // except certificates, whose first reminder is 60 days ahead.
        // Re-alert on a cooldown per document+tier, same pattern as
        // gps:check-offline — otherwise every already-expired item (no lower bound
        // on how overdue) gets pushed again every single day forever.
        $alerts = collect(AlertService::all(60))
            ->filter(fn (array $a) => $a['days'] <= ($a['type'] === 'compliance' ? 60 : 30))
            ->filter(fn (array $a) => $this->isNewAlert($a));

        if ($alerts->isEmpty()) {
            $this->info('No new expiry alerts to send today.');
            return self::SUCCESS;
        }

        $alertsByPermission = $alerts->groupBy(fn (array $a) => self::TYPE_PERMISSIONS[$a['type']] ?? null)
            ->filter(fn ($_, $permission) => $permission !== null);

        $pushCount = 0;

        foreach ($alertsByPermission as $permission => $permissionAlerts) {
            $recipients = User::whereNotNull('fcm_token')->get()
                ->filter(fn (User $u) => $u->hasPermission($permission));

            foreach ($recipients as $user) {
                foreach ($this->ownOnly($user, $permissionAlerts) as $alert) {
                    $status = $alert['days'] < 0 ? 'IMEPITWA MUDA' : "siku {$alert['days']} zilizobaki";
                    $fcm->sendToToken(
                        $user->fcm_token,
                        $alert['title'],
                        "{$alert['subtitle']} — {$status}",
                        // href tells the app which screen to open when tapped.
                        ['type' => 'expiry_alert', 'alert_type' => $alert['type'], 'href' => $alert['href']],
                    );
                    $pushCount++;
                }
            }
        }

        $this->info("Sent {$pushCount} expiry alert push(es).");
        return self::SUCCESS;
    }

    /** Drivers only hear about the truck assigned to them; office staff get every alert. */
    private function ownOnly(User $user, Collection $alerts): Collection
    {
        if ($user->role?->slug !== 'driver') {
            return $alerts;
        }

        $truckId = $user->driver?->vehicle?->id;

        return $alerts->filter(fn (array $a) => $truckId !== null && ($a['vehicle_id'] ?? null) === $truckId);
    }

    private function isNewAlert(array $alert): bool
    {
        if ($alert['type'] === 'compliance' && $alert['days'] >= 0) {
            // One reminder each at 60, 30, 14, 7 and 1 day(s) before expiry. The key
            // carries the expiry date, so a renewal starts the cycle afresh.
            $stage = collect([1, 7, 14, 30, 60])->first(fn (int $d) => $alert['days'] <= $d);

            return Cache::add("expiry_alert:{$alert['key']}:{$stage}", 1, now()->addDays(70));
        }

        $tier = match (true) {
            $alert['days'] < 0  => 'expired',
            $alert['days'] <= 7 => 'critical',
            default             => 'warning',
        };

        return Cache::add("expiry_alert:{$alert['key']}:{$tier}", 1, now()->addDays(7));
    }
}
