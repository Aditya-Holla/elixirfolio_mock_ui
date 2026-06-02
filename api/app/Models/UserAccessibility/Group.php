<?php

namespace App\Models\UserAccessibility; //TODO Need to change folder

use App\Models\User;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Group extends Model
{
    use HasFactory;
    use HasSlug;

    protected $fillable = ['name', 'code', 'type', 'description'];

    protected $casts = [
        'description' => 'array',
    ];

    /**
     * Get the options for generating the slug.
     */
    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('code');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'group_users', 'group_id', 'user_id')
            ->withTimestamps();
    }

    public function groupEntities() //TODO Need to rename it entities
    {
        return $this->hasMany(GroupEntity::class);
    }
}
