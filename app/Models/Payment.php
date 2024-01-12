<?php

namespace App\Models;

use App\Enums\PaymentMethodEnum;
use App\Enums\PaymentStatusEnum;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = [
        'bot_id',
        'user_id',
        'payment_method',
        'file_id',
        'status',
        'description',
        'amount',
        'acceptor_id'
    ];
    protected $casts = [
        'status' => PaymentStatusEnum::class,
        'payment_method' => PaymentMethodEnum::class
    ];

    public function acceptor(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bot(): BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paymentSentMessages(): HasMany
    {
        return $this->hasMany(PaymentSentMessage::class, 'payment_id');
    }
}
