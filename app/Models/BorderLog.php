<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One truck's crossing at a border post: what the schedule says the permit/toll
 * should cost, what was actually paid, and whether the driver was sent back to
 * wait. overcharge_amount and delay_days are what the Toll & Border report (13
 * Nov 2026) asks management to track every month.
 */
class BorderLog extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'trip_id', 'permit_id', 'toll_schedule_id', 'vehicle_plate',
        'border_name', 'officer_name', 'arrived_at', 'permit_received_at',
        'official_amount', 'amount_paid', 'overcharge_amount', 'currency',
        'returned_to_border', 'return_reason', 'delay_days', 'notes', 'created_by',
    ];

    protected $casts = [
        'arrived_at'          => 'datetime',
        'permit_received_at'  => 'datetime',
        'official_amount'     => 'decimal:2',
        'amount_paid'         => 'decimal:2',
        'overcharge_amount'   => 'decimal:2',
        'returned_to_border'  => 'boolean',
        'delay_days'          => 'decimal:2',
    ];

    protected static function booted()
    {
        // Overcharge is always derived from paid vs official — never trust client input for it.
        static::saving(function (BorderLog $log) {
            $log->overcharge_amount = max(0, (float) $log->amount_paid - (float) $log->official_amount);
        });
    }

    public function trip()         { return $this->belongsTo(Trip::class); }
    public function permit()       { return $this->belongsTo(Permit::class); }
    public function tollSchedule() { return $this->belongsTo(TollSchedule::class); }
    public function creator()      { return $this->belongsTo(User::class, 'created_by'); }
}
