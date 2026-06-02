<?php

namespace App\Models\IBGateway\Connection;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\IBGateway\Account\IbUserAccount;
use App\Models\IBGateway\Custodian;
use App\Models\IBGateway\IBConnection;
use App\Models\SnapTrade\SnaptradeConnection;

class Connection extends Model
{
    protected $fillable = [
        'name',
        'custodian_id',
    ];

    public function custodian(): BelongsTo
    {
        return $this->belongsTo(Custodian::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ibConnection(): HasOne
    {
        return $this->hasOne(IBConnection::class);
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(IbUserAccount::class);
    }

    public function snaptradeConnection(): HasOne
    {
        return $this->hasOne(SnaptradeConnection::class);
    }

}
