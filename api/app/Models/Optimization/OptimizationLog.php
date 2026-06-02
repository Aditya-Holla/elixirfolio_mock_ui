<?php

namespace App\Models\Optimization;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Laravel\Sanctum\HasApiTokens;

class OptimizationLog extends Model
{
    use HasApiTokens, HasFactory;

    protected $fillable = [
        'user_id',
        'configuration',
        'executed_at',
        'completed_at',
        'run_time',
        'is_successful',
        'metadata',
    ];

    protected $casts = [
        'configuration' => 'json',
        'metadata' => 'json',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
