<?php

namespace App\Models;

use App\Enums\TransactionTypeEnum;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class WalletTransaction extends Model
{
    use HasUlids;

    protected $fillable = [
        'user_wallet_id',
        'type',
        'balance',
        'applicator_type',
        'applicator_id'
    ];
    protected $casts = [
        'type' => TransactionTypeEnum::class
    ];

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(UserWallet::class);
    }

    public function applicator(): MorphTo
    {
        return $this->morphTo();
    }
}
