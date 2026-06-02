<?php

namespace App\Models\SnapTrade;

use App\Models\Subscription\SubscriptionAllocation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class SnaptradeUserAccount extends Model
{
    protected $fillable = [
        'connection_id',
        'account_id',
        'name',
        'institution_account_id',
        'cash',
        'net_liquidation',
        'positions',
        'balances',
        'orders',
    ];

    protected $casts = [
        'positions' => 'array',
        'balances' => 'array',
        'orders' => 'array',
        'cash' => 'decimal:4',
        'net_liquidation' => 'decimal:4',
    ];

    public function connection(): BelongsTo
    {
        return $this->belongsTo(SnaptradeConnection::class, 'connection_id');
    }

    public function subscriptionAllocations(): MorphMany
    {
        return $this->morphMany(SubscriptionAllocation::class, 'accountable');
    }
}
