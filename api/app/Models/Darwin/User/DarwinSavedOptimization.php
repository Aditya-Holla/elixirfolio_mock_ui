<?php

namespace App\Models\Darwin\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DarwinSavedOptimization extends Model
{
    protected $fillable = [
        'darwin_saved_configuration_id',
        'darwin_result',
        'is_manual',
        'optimization_id',
        'meta',
    ];

    protected $casts = [
        'darwin_result' => 'json',
        'is_manual' => 'boolean',
        'meta' => 'json',
    ];

    public function darwinSavedConfiguration(): BelongsTo
    {
        return $this->belongsTo(DarwinSavedConfiguration::class);
    }
}
