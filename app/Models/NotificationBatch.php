<?php

namespace App\Models;

use App\Enums\Channel;
use App\Enums\Priority;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NotificationBatch extends Model
{
    use HasUuids;

    protected $table = 'notification_batches';

    protected $fillable = [
        'id',
        'channel',
        'priority',
        'payload',
        'idempotency_key',
        'recipients_total',
        'requested_by',
    ];

    protected $casts = [
        'channel'  => Channel::class,
        'priority' => Priority::class,
        'payload'  => 'array',
        'recipients_total' => 'integer',
    ];

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'batch_id');
    }
}
