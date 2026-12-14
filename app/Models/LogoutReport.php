<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogoutReport extends Model
{
    protected $fillable = [
        'user_session_id',
        'user_id',
        'file_path',
        'summary',
        'email_status',
        'email_error',
        'recipients',
        'generated_at',
        'emailed_at',
    ];

    protected function casts(): array
    {
        return [
            'summary' => 'array',
            'generated_at' => 'datetime',
            'emailed_at' => 'datetime',
        ];
    }

    public function userSession(): BelongsTo
    {
        return $this->belongsTo(UserSession::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
