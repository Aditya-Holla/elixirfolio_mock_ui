<?php

namespace App\Models\Darwin\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DarwinSavedConfiguration extends Model
{
    protected $fillable = ['name', 'darwin_configuration', 'user_id'];

    protected $casts = [
        'darwin_configuration' => 'json',
    ];

    public function darwinSavedOptimizations(): HasMany
    {
        return $this->hasMany(DarwinSavedOptimization::class);
    }

    public function latestDarwinSavedOptimization(): HasOne
    {
        return $this->hasOne(DarwinSavedOptimization::class)->latestOfMany();
    }
}
