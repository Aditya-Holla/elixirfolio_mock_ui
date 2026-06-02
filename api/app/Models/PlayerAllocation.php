<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PlayerAllocation extends Model
{
    use HasFactory;

    protected $fillable = ['player_id', 'player_type', 'allocation'];

    protected $casts = [
        'allocation' => 'json',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
