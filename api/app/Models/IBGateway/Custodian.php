<?php

namespace App\Models\IBGateway;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\IBGateway\Connection\Connection;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class Custodian extends Model
{
    use HasSlug;

    protected $fillable = [
        'name',
    ];

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug');
    }

    public function connections(): HasMany
    {
        return $this->hasMany(Connection::class);
    }
}
