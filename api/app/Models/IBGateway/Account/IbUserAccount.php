<?php

namespace App\Models\IBGateway\Account;

use Illuminate\Database\Eloquent\Model;
use App\Models\IBGateway\Connection\Connection;
use App\Models\Subscription\SubscriptionAllocation;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class IbUserAccount extends Model
{
    protected $fillable = [
        'name',
        'account_id',
        'net_liquidation',
        'cash',
        'positions',
        'details_reported_at',
        'connection_id',
    ];

    protected $casts = [
        'positions' => 'array',
    ];

    public function connection(): BelongsTo
    {
        return $this->belongsTo(Connection::class, 'connection_id');
    }

    public function subscriptionAllocations(): MorphMany
    {
        return $this->morphMany(SubscriptionAllocation::class, 'accountable');
    }
}
