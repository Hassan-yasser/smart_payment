<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OTP extends Model
{
    use HasFactory;

    
    protected $table = 'otps';
    protected $fillable = ['email', 'purpose', 'code', 'expires_at', 'last_sent_at', 'resend_available_at', 'attempts', 'verified_at', 'consumed_at'];

    
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'resend_available_at' => 'datetime',
            'verified_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }
}
