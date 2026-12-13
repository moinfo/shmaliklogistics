<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One payment for a ComplianceItem, with its receipt and certificate. */
class ComplianceRenewal extends Model
{
    protected $fillable = [
        'compliance_item_id', 'amount', 'currency', 'paid_date',
        'issue_date', 'expiry_date', 'receipt_path', 'receipt_name',
        'certificate_path', 'certificate_name', 'notes', 'created_by',
    ];

    protected $casts = [
        'amount'      => 'decimal:2',
        'paid_date'   => 'date',
        'issue_date'  => 'date',
        'expiry_date' => 'date',
    ];

    protected $hidden = ['receipt_path', 'certificate_path'];

    public function item()
    {
        return $this->belongsTo(ComplianceItem::class, 'compliance_item_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
