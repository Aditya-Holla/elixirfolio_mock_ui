<?php

namespace App\Models\Subscription;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SubscriptionAllocation extends Model
{
    protected $fillable = ['accountable_id', 'accountable_type', 'player_id', 'player_type', 'target_allocation'];

    protected $casts = [
        'target_allocation' => 'decimal:2',
    ];

    public function accountable(): MorphTo
    {
        return $this->morphTo();
    }
}
