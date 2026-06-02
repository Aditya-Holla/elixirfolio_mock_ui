<?php

namespace App\Models\UserAccessibility;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class GroupEntity extends Model
{
    use HasFactory;

    protected $fillable = ['group_id', 'entity_id', 'entity_type'];

    /**
     * Get the group that owns the polymorphic relationship.
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * Get the parent entity.
     */
    public function entity()
    {
        return $this->morphTo();
    }
}
