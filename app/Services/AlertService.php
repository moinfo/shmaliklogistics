<?php

namespace App\Services;

use App\Models\BillingDocument;
use App\Models\ComplianceItem;
use App\Models\Driver;
use App\Models\GpsEvent;
use App\Models\Permit;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonInterface;

class AlertService
{
    public static function count(?User $user = null): int
    {
        return count(self::visibleTo($user, 30));
    }

    /** Alerts for the web UI: certificates only show to users allowed to see them. */
    public static function visibleTo(?User $user, int $days = 30): array
    {
        $alerts = self::all($days);

        if ($user?->hasPermission('compliance.view')) {
            return $alerts;
        }

        return array_values(array_filter($alerts, fn (array $a) => $a['type'] !== 'compliance'));
    }

    private static function daysLeft(CarbonInterface $date): int
    {
        return (int) now()->startOfDay()->diffInDays($date->copy()->startOfDay(), false);
    }

    public static function all(int $days = 30): array
    {
        $alerts = [];

        // Driver licence expiries
        foreach (Driver::whereNotNull('license_expiry')
            ->where('license_expiry', '<=', now()->addDays($days))
            ->where('status', '!=', 'inactive')
            ->orderBy('license_expiry')
            ->get(['id', 'name', 'license_expiry']) as $d) {
            $left = (int) now()->startOfDay()->diffInDays($d->license_expiry->copy()->startOfDay(), false);
            $alerts[] = [
                'key'      => "licence:{$d->id}",
                'type'     => 'licence',
                'icon'     => '🪪',
                'color'    => $left < 0 ? '#EF4444' : ($left <= 7 ? '#F59E0B' : '#F97316'),
                'title'    => $left < 0 ? 'Driver Licence EXPIRED' : 'Driver Licence expiring',
                'subtitle' => $d->name,
                'days'     => $left,
                'href'     => "/system/drivers/{$d->id}",
            ];
        }

        // Driver visa expiries
        foreach (Driver::whereNotNull('visa_expiry')
            ->where('visa_expiry', '<=', now()->addDays($days))
            ->where('status', '!=', 'inactive')
            ->orderBy('visa_expiry')
            ->get(['id', 'name', 'visa_expiry']) as $d) {
            $left = (int) now()->startOfDay()->diffInDays($d->visa_expiry->copy()->startOfDay(), false);
            $alerts[] = [
                'key'      => "visa:{$d->id}",
                'type'     => 'visa',
                'icon'     => '🛂',
                'color'    => $left < 0 ? '#EF4444' : ($left <= 7 ? '#F59E0B' : '#F97316'),
                'title'    => $left < 0 ? 'Driver Visa EXPIRED' : 'Driver Visa expiring',
                'subtitle' => $d->name,
                'days'     => $left,
                'href'     => "/system/drivers/{$d->id}",
            ];
        }

        // Permit expiries
        foreach (Permit::where('expiry_date', '<=', now()->addDays($days))
            ->where('expiry_date', '>=', now()->subDays(14))
            ->orderBy('expiry_date')
            ->get(['id', 'permit_type', 'vehicle_plate', 'expiry_date']) as $p) {
            $left = (int) now()->startOfDay()->diffInDays($p->expiry_date->copy()->startOfDay(), false);
            $alerts[] = [
                'key'      => "permit:{$p->id}",
                'type'     => 'permit',
                'icon'     => '📋',
                'color'    => $left < 0 ? '#EF4444' : ($left <= 7 ? '#F59E0B' : '#F97316'),
                'title'    => $left < 0 ? "{$p->permit_type} Permit EXPIRED" : "{$p->permit_type} Permit expiring",
                'subtitle' => $p->vehicle_plate,
                'days'     => $left,
                'href'     => "/system/permits/{$p->id}",
            ];
        }

        // Overdue invoices
        foreach (BillingDocument::where('type', 'invoice')
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->whereNotNull('due_date')
            ->where('due_date', '<', now()->startOfDay())
            ->with('client:id,name')
            ->orderBy('due_date')
            ->get(['id', 'document_number', 'client_id', 'due_date', 'total']) as $inv) {
            $left = (int) now()->startOfDay()->diffInDays($inv->due_date->copy()->startOfDay(), false);
            $alerts[] = [
                'key'      => "invoice:{$inv->id}",
                'type'     => 'invoice',
                'icon'     => '💰',
                'color'    => '#EF4444',
                'title'    => 'Invoice Overdue',
                'subtitle' => "{$inv->document_number} — " . ($inv->client?->name ?? '—'),
                'days'     => $left,
                'href'     => "/system/billing/invoices/{$inv->id}",
            ];
        }

        // Vehicle document expiries — built-in columns and custom document types.
        // Vehicles in maintenance still need valid papers, so only retired ones are skipped.
        $documentLabels = Vehicle::documentLabels();
        $vehicles       = Vehicle::where('status', '!=', 'retired')->orderBy('plate')->get();
        $limit          = now()->addDays($days);

        foreach ($vehicles as $v) {
            foreach ($documentLabels as $key => $label) {
                $expiry = $v->documentDate($key);
                if (! $expiry || $expiry->gt($limit)) {
                    continue;
                }

                $left     = self::daysLeft($expiry);
                $alerts[] = [
                    'key'      => "vehicle:{$v->id}:{$key}",
                    'type'     => 'vehicle',
                    'icon'     => '🚗',
                    'color'    => $left < 0 ? '#EF4444' : ($left <= 7 ? '#F59E0B' : '#F97316'),
                    'title'    => $left < 0 ? "Vehicle {$label} EXPIRED" : "Vehicle {$label} expiring",
                    'subtitle' => $v->plate,
                    'vehicle_id' => $v->id,
                    'days'     => $left,
                    'href'     => "/system/fleet/{$v->id}",
                ];
            }
        }

        // Company certificates & renewals. Items tied to a vehicle document are
        // skipped here: the vehicle loop above already reports them.
        foreach (ComplianceItem::whereNull('vehicle_document')->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', $limit)
            ->with('vehicle:id,plate')
            ->orderBy('expiry_date')
            ->get() as $item) {
            $left     = self::daysLeft($item->expiry_date);
            $alerts[] = [
                'key'      => "compliance:{$item->id}:{$item->expiry_date->toDateString()}",
                'type'     => 'compliance',
                'icon'     => '📜',
                'color'    => $left < 0 ? '#EF4444' : ($left <= 7 ? '#F59E0B' : '#F97316'),
                'title'    => $left < 0 ? "{$item->name} EXPIRED" : "{$item->name} expiring",
                'subtitle' => $item->subject,
                'days'     => $left,
                'href'     => "/system/compliance/{$item->id}",
            ];
        }

        // Unacknowledged tracker alerts from the last 2 days (zone enter/exit is informational, not listed here)
        foreach (GpsEvent::with('vehicle:id,plate')
            ->whereNull('acknowledged_at')
            ->where('severity', '!=', 'info')
            ->where('occurred_at', '>=', now()->subDays(2))
            ->latest('occurred_at')
            ->limit(20)
            ->get() as $e) {
            [$label, $icon] = GpsEvent::TYPES[$e->type] ?? [$e->type, '📡'];
            $alerts[] = [
                'key'      => 'gps:tracking',
                'type'     => 'gps',
                'icon'     => $icon,
                'color'    => $e->severity === 'critical' ? '#EF4444' : '#F59E0B',
                'title'    => $label,
                'subtitle' => $e->message,
                'vehicle_id' => $e->vehicle_id,
                'days'     => 0,
                'href'     => '/system/fleet/tracking-alerts',
            ];
        }

        // Sort: most urgent first (lowest days value)
        usort($alerts, fn($a, $b) => $a['days'] <=> $b['days']);

        return $alerts;
    }
}
