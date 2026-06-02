<?php

namespace App\Models\SnapTrade;

use App\Models\IBGateway\Connection\Connection;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SnaptradeConnection extends Model
{
    protected $fillable = [
        'connection_id',
        'user_id',
        'snaptrade_user_id',
        'snaptrade_connection_id',
    ];

    public function connection(): BelongsTo
    {
        return $this->belongsTo(Connection::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function snaptradeUser(): BelongsTo
    {
        return $this->belongsTo(SnaptradeUser::class);
    }

    public function userAccounts(): HasMany
    {
        return $this->hasMany(SnaptradeUserAccount::class, 'connection_id');
    }
}
