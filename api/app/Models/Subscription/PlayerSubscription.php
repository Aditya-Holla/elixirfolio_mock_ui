<?php

namespace App\Models\Subscription;

use App\Models\User;
use App\Models\UserAccessibility\Group;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PlayerSubscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'player_id',
        'player_type',
        'frequency',
        'configuration',
        'is_manually_subscribed',
        'meta',
        'group_id',
        'reallocate_monthly',
        'reallocate_weekly',
        'reallocate_quarterly',
    ];

    protected $casts = [
        'configuration' => 'json',
        'is_manually_subscribed' => 'boolean',
        'meta' => 'json',
        'reallocate_monthly' => 'boolean',
        'reallocate_weekly' => 'boolean',
        'reallocate_quarterly' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }
}
