<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'action',
        'auditable_type',
        'auditable_id',
        'actor_type',
        'actor_id',
        'route',
        'method',
        'ip_address',
        'user_agent',
        'status_code',
        'old_values',
        'new_values',
        'metadata',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'metadata' => 'array',
    ];
}
