<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class UserWallet extends Model
{
    use HasUlids;

    protected $fillable = [
        'user_id',
        'bot_id',
        'currency',
        'balance',
        'blocked_balance'
    ];
}
