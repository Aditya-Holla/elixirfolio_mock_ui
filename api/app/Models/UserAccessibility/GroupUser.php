<?php

namespace App\Models\UserAccessibility;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class GroupUser extends Model
{
    use HasFactory;

    protected $table = 'group_users';

    protected $fillable = ['user_id', 'group_id'];

    /**
     * Get the user that owns the user group.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the group that owns the user group.
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }
}
