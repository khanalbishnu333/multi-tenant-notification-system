<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Notification extends Model
{
    use HasFactory, \App\Traits\HasTenant;

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->uuid = (string) \Illuminate\Support\Str::uuid();
        });
    }

    protected $fillable = [
        'uuid',
        'tenant_id',
        'sender_id',
        'is_public',
        'channel',
        'content',
        'scheduled_at',
        'status',
        'attempts',
        'processed_at',
        'metadata'
    ];

    protected $casts = [
        'status'       => \App\Enums\NotificationStatus::class,
        'channel'      => \App\Enums\NotificationType::class,
        'processed_at' => 'datetime',
        'scheduled_at' => 'datetime',
        'metadata'     => 'array',
        'is_public'    => 'boolean',
    ];

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipientUsers()
    {
        return $this->belongsToMany(User::class, 'notification_recipients')
            ->withPivot(['status', 'attempts', 'processed_at', 'error'])
            ->withTimestamps();
    }
    public function scopeFilter($query, array $filters)
    {
        // Base Status & Public/Private Filters
        $query->when($filters['status'] ?? null, fn($q, $s) => $q->where('status', $s));
        $query->when(isset($filters['is_public']), fn($q) => $q->where('is_public', (bool) $filters['is_public']));

        // Channel & Type Filters
        $query->when($filters['channel'] ?? $filters['type'] ?? null, fn($q, $c) => $q->where('channel', $c));

        // Sender & Recipient Filters (Supports UUID-based lookup)
        $query->when($filters['sender_id'] ?? null, fn($q, $s) => $q->where('sender_id', $s));
        $query->when($filters['recipient_id'] ?? $filters['user_id'] ?? null, function ($q, $id) {
            $q->where(function ($sub) use ($id) {
                $sub->where('is_public', true)
                    ->orWhereHas('recipientUsers', fn($sq) => $sq->where('users.uuid', $id));
            });
        });

        // Content Search Engine
        $query->when($filters['search'] ?? null, fn($q, $s) => $q->where('content', 'LIKE', "%{$s}%"));

        return $query;
    }
}
