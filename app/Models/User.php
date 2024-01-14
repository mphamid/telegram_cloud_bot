<?php

namespace App\Models;

use App\Enums\Telegram\AccessLevelEnum;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $account_id
 * @property string $username
 * @property string $first_name
 * @property string $last_name
 * @property string $mobile
 * @property string $email
 * @property AccessLevelEnum $accessLevel
 */
class User extends Model
{
    use HasUlids;

    protected $fillable = [
        'account_id',
        'username',
        'first_name',
        'last_name',
        'mobile',
        'email',
    ];

    public function bot()
    {
        return $this->belongsToMany(Bot::class)->withPivot('last_payment_state', 'last_state', 'is_active', 'prompt_message_id', 'menu_message_id');
    }

    public function wallets()
    {
        return $this->hasMany(UserWallet::class);
    }

    public function accounts()
    {
        return $this->hasMany(Account::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'user_id');
    }
}
