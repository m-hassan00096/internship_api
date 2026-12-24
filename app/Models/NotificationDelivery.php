<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationDelivery extends Model
{
    protected $fillable = [
        'channel',
        'event_key',
        'title',
        'subtitle',
        'recipient',
        'status',
        'status_label',
        'provider_response_code',
        'sent_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provider_response_code' => 'integer',
            'sent_at' => 'datetime',
        ];
    }
}
