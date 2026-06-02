<?php

namespace App\Models\SnapTrade;

use App\Models\IBGateway\Custodian;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SnaptradeUser extends Model
{
    protected $fillable = [
        'user_id',
        'custodian_id',
        'snaptrade_user_id',
        'snaptrade_user_secret',
        'connection_setup_at',
    ];

    protected $hidden = [
        'snaptrade_user_secret',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function custodian(): BelongsTo
    {
        return $this->belongsTo(Custodian::class);
    }
}
