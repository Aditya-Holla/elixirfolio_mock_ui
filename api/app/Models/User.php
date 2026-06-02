<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Laravel\Sanctum\HasApiTokens;
use App\Models\IBGateway\IBConnection;
use Spatie\Permission\Traits\HasRoles;
use App\Models\UserAccessibility\Group;
use Illuminate\Notifications\Notifiable;
use App\Models\Optimization\OptimizationLog;
use App\Models\Subscription\PlayerSubscription;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\IBGateway\Connection\Connection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\PlayerAllocation; //TODO: Need to change parent folder.
use App\Models\Subscription\SubscriptionAllocation;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'settings',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'settings' => 'array',
        ];
    }

    public function optimizationLogs(): HasMany
    {
        return $this->hasMany(OptimizationLog::class);
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_users', 'user_id', 'group_id')
            ->withTimestamps();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(PlayerSubscription::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PlayerAllocation::class);
    }

    public function subscriptionAllocations(): HasMany
    {
        return $this->hasMany(SubscriptionAllocation::class);
    }

    public function ibConnections(): HasMany
    {
        return $this->hasMany(IBConnection::class);
    }

    public function activeIBConnection()
    {
        return $this->hasOne(IBConnection::class)
            ->whereIn('status', ['connecting', 'connected', 'idle'])
            ->latest();
    }

    public function connections(): HasMany
    {
        return $this->hasMany(Connection::class);
    }
}
