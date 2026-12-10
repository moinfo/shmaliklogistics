<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AlertService;
use App\Services\FcmService;
use Illuminate\Console\Command;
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
    ];

    public function handle(FcmService $fcm): int
    {
        // expired + critical + warning; drop "notice" (days > 30) to avoid noise.
        // Re-alert on a 7-day cooldown per item+severity tier, same pattern as
        // gps:check-offline — otherwise every already-expired item (no lower bound
        // on how overdue) gets pushed again every single day forever.
        $alerts = collect(AlertService::all(30))
            ->filter(fn (array $a) => $a['days'] <= 30)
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
                foreach ($permissionAlerts as $alert) {
                    $status = $alert['days'] < 0 ? 'IMEPITWA MUDA' : "siku {$alert['days']} zilizobaki";
                    $fcm->sendToToken(
                        $user->fcm_token,
                        $alert['title'],
                        "{$alert['subtitle']} — {$status}",
                        ['type' => 'expiry_alert', 'alert_type' => $alert['type']],
                    );
                    $pushCount++;
                }
            }
        }

        $this->info("Sent {$pushCount} expiry alert push(es).");
        return self::SUCCESS;
    }

    private function isNewAlert(array $alert): bool
    {
        $tier = match (true) {
            $alert['days'] < 0  => 'expired',
            $alert['days'] <= 7 => 'critical',
            default             => 'warning',
        };

        return Cache::add("expiry_alert:{$alert['type']}:{$alert['href']}:{$tier}", 1, now()->addDays(7));
    }
}
