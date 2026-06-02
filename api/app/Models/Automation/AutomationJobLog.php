<?php

namespace App\Models\Automation;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AutomationJobLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'error_message',
        'meta',
    ];

    protected $casts = [
        'error_message' => 'json',
        'meta' => 'json',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
