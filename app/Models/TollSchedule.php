<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TollSchedule extends Model
{
    protected $fillable = [
        'route_from', 'route_to', 'official_toll', 'currency',
        'is_active', 'notes', 'created_by',
    ];

    protected $casts = [
        'official_toll' => 'decimal:2',
        'is_active'     => 'boolean',
    ];

    public function creator()   { return $this->belongsTo(User::class, 'created_by'); }
    public function borderLogs() { return $this->hasMany(BorderLog::class); }

    public static array $currencies = ['USD', 'TZS', 'ZMW', 'CDF', 'MWK', 'KES', 'ZAR'];
}
