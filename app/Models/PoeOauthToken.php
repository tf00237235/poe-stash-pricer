<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PoeOauthToken extends Model
{
    use HasFactory;

    protected $fillable = [
        'account_name',
        'access_token',
        'refresh_token',
        'expires_at',
        'scope',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
