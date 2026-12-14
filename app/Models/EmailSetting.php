<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailSetting extends Model
{
    protected $fillable = [
        'enabled',
        'send_on_logout',
        'recipients',
        'from_address',
        'from_name',
        'smtp_host',
        'smtp_port',
        'smtp_username',
        'smtp_password',
        'smtp_encryption',
    ];

    protected $hidden = ['smtp_password'];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'send_on_logout' => 'boolean',
            'recipients' => 'array',
            'smtp_port' => 'integer',
            'smtp_password' => 'encrypted',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'enabled' => false,
            'send_on_logout' => true,
            'recipients' => [],
            'smtp_port' => 587,
            'smtp_encryption' => 'tls',
        ]);
    }

    public function recipientList(): array
    {
        return collect($this->recipients ?? [])
            ->filter(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
            ->values()
            ->all();
    }
}
