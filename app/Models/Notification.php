<?php

namespace App\Models;

use App\Enums\Channel;
use App\Enums\NotificationStatus;
use App\Enums\Priority;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Notification extends Model
{
    use HasUuids;

    protected $table = 'notifications';

    protected $fillable = [
        'id',
        'batch_id',
        'subscriber_id',
        'recipient',
        'channel',
        'priority',
        'status',
        'payload',
        'attempts',
        'last_error',
        'sent_at',
        'delivered_at',
        'dropped_at',
        'provider_message_id',
    ];

    protected $casts = [
        'channel'      => Channel::class,
        'priority'     => Priority::class,
        'status'       => NotificationStatus::class,
        'payload'      => 'array',
        'attempts'     => 'integer',
        'sent_at'      => 'datetime',
        'delivered_at' => 'datetime',
        'dropped_at'   => 'datetime',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(NotificationBatch::class, 'batch_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(NotificationEvent::class, 'notification_id');
    }
}
