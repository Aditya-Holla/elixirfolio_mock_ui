<?php

namespace App\Models\IBGateway;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\IBGateway\Connection\Connection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class IBConnection extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'ib_connections';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'connection_id',
        'instance_id',
        'connection_type', // 'ec2' or 'fargate'
        'ib_username',
        'status',
        'connected_at',
        'last_activity_at',
        'terminated_at',
        'termination_reason',
        'public_ip',
        'private_ip',
        'error_message',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'connected_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'terminated_at' => 'datetime',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [];

    /**
     * Get the user that owns the connection.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function userConnection(): BelongsTo
    {
        return $this->belongsTo(Connection::class, 'connection_id');
    }

    /**
     * Scope a query to only include active connections.
     */
    public function scopeActive($query)
    {
        return $query->whereIn('status', ['connecting', 'connected', 'idle']);
    }

    /**
     * Scope a query to only include connected connections.
     */
    public function scopeConnected($query)
    {
        return $query->where('status', 'connected');
    }

    /**
     * Scope a query to only include terminated connections.
     */
    public function scopeTerminated($query)
    {
        return $query->where('status', 'terminated');
    }

    /**
     * Scope a query for a specific user.
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Check if the connection is active.
     */
    public function isActive(): bool
    {
        return in_array($this->status, ['connecting', 'connected', 'idle']);
    }

    /**
     * Check if the connection is connected.
     */
    public function isConnected(): bool
    {
        return $this->status === 'connected';
    }

    /**
     * Check if the connection is idle.
     */
    public function isIdle(): bool
    {
        return $this->status === 'idle';
    }

    /**
     * Check if the connection is terminated.
     */
    public function isTerminated(): bool
    {
        return $this->status === 'terminated';
    }

    /**
     * Get the idle time in seconds.
     */
    public function getIdleSeconds(): ?int
    {
        if (!$this->last_activity_at) {
            return null;
        }

        return now()->diffInSeconds($this->last_activity_at);
    }

    /**
     * Update the last activity timestamp.
     */
    public function updateActivity(): void
    {
        $this->update(['last_activity_at' => now()]);
    }

    /**
     * Mark the connection as connected.
     */
    public function markAsConnected(): void
    {
        $this->update([
            'status' => 'connected',
            'connected_at' => now(),
            'last_activity_at' => now(),
        ]);
    }

    /**
     * Mark the connection as idle.
     */
    public function markAsIdle(): void
    {
        $this->update(['status' => 'idle']);
    }

    /**
     * Mark the connection as terminated.
     */
    public function markAsTerminated(string $reason = 'user_requested', ?string $errorMessage = null): void
    {
        $this->update([
            'status' => 'terminated',
            'terminated_at' => now(),
            'termination_reason' => $reason,
            'error_message' => $errorMessage,
        ]);
    }

    /**
     * Mark the connection as error.
     */
    public function markAsError(string $errorMessage): void
    {
        $this->update([
            'status' => 'error',
            'error_message' => $errorMessage,
        ]);
    }

    /**
     * Get the connection duration in seconds.
     */
    public function getDurationSeconds(): ?int
    {
        if (!$this->connected_at) {
            return null;
        }

        $endTime = $this->terminated_at ?? now();
        return $this->connected_at->diffInSeconds($endTime);
    }

    /**
     * Get a human-readable status.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'connecting' => 'Connecting',
            'connected' => 'Connected',
            'idle' => 'Idle',
            'terminated' => 'Terminated',
            'error' => 'Error',
            default => 'Unknown',
        };
    }
}
