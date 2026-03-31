<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use HasFactory, SoftDeletes;

    
    protected $fillable = [
        'user_id',
        'shipment_id',
        'method',
        'amount',
        'discount_percentage',
        'final_amount',
        'refund_amount',
        'status',
        'refund_status',
        'gateway_status',
        'reference',
        'refund_reference',
        'invoice_number',
        'description',
        'refund_reason',
        'paid_at',
        'refund_requested_at',
        'refund_reviewed_at',
        'refunded_at',
        'refund_reviewed_by',
    ];

    
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'discount_percentage' => 'decimal:2',
            'final_amount' => 'decimal:2',
            'refund_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'refund_requested_at' => 'datetime',
            'refund_reviewed_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    
    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }
}
