<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/** A certificate, licence or other paper that expires and has to be paid again. */
class ComplianceItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'category', 'authority', 'reference_number',
        'vehicle_id', 'vehicle_document', 'asset_name',
        'expiry_date', 'amount_due', 'amount_currency', 'notes', 'created_by',
    ];

    protected $casts = ['expiry_date' => 'date', 'amount_due' => 'decimal:2'];

    private const SOON_DAYS = 30;

    public static array $categories = [
        'business' => 'Business',
        'vehicle'  => 'Vehicle',
        'property' => 'Property',
        'other'    => 'Other',
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function renewals()
    {
        return $this->hasMany(ComplianceRenewal::class)->orderByDesc('expiry_date')->orderByDesc('id');
    }

    /**
     * For an item tied to a vehicle document, the date on the vehicle wins, so
     * editing the vehicle and editing this item can never disagree.
     */
    public function currentExpiry(): ?Carbon
    {
        if ($this->vehicle_document && $this->vehicle) {
            return $this->vehicle->documentDate($this->vehicle_document);
        }

        return $this->expiry_date;
    }

    /** Set the expiry here and, when linked, on the vehicle too. */
    public function applyExpiry(Carbon $date): void
    {
        $this->update(['expiry_date' => $date]);

        if ($this->vehicle_document && $this->vehicle) {
            $this->vehicle->setDocumentDate($this->vehicle_document, $date);
        }
    }

    /** The fields shown in lists, shared by the web pages and the mobile API. */
    public function summary(): array
    {
        $expiry = $this->currentExpiry();
        $days   = $expiry ? (int) now()->startOfDay()->diffInDays($expiry->copy()->startOfDay(), false) : null;

        return [
            'id'               => $this->id,
            'name'             => $this->name,
            'category'         => $this->category,
            'category_label'   => self::$categories[$this->category] ?? $this->category,
            'authority'        => $this->authority,
            'reference_number' => $this->reference_number,
            'subject'          => $this->subject,
            'expiry_date'      => $expiry?->toDateString(),
            'days'             => $days,
            'state'            => match (true) {
                $days === null           => 'unknown',
                $days < 0                => 'expired',
                $days <= self::SOON_DAYS => 'soon',
                default                  => 'valid',
            },
        ];
    }

    public function getSubjectAttribute(): string
    {
        return $this->vehicle?->plate
            ?? ($this->asset_name ?: (self::$categories[$this->category] ?? $this->category));
    }
}
