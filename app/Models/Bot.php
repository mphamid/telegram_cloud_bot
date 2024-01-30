<?php

namespace App\Models;

use App\Enums\ServerSelectionType;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $name
 * @property string $username
 * @property string $token
 * @property bool|int $is_active
 * @property float $credit
 * @property float $create_fee
 * @property float $charge_fee
 * @property float $create_price
 * @property string $welcome_message
 * @property mixed $pivot
 */
class Bot extends Model
{
    use HasUlids;

    protected $fillable = [
        'name',
        'username',
        'token',
        'credit',
        'create_fee',
        'charge_fee',
        'create_price',
        'user_first_credit',
        'welcome_message',
        'server_selection',
        'is_active'
    ];

    protected $casts = [
        'server_selection' => ServerSelectionType::class,
    ];

    public function users()
    {
        return $this->belongsToMany(User::class)->withPivot('last_payment_state', 'last_state', 'is_active', 'prompt_message_id', 'menu_message_id');
    }

    public function servers()
    {
        return $this->belongsToMany(Server::class);
    }

    public function admins()
    {
        return $this->belongsToMany(User::class, 'bot_admins')->withPivot('is_active');
    }

    public function serverConfig()
    {
        return $this->hasMany(ServerConfiguration::class);
    }

    public function credits()
    {
        return $this->hasMany(BotCreditLog::class);
    }

    public function account()
    {
        return $this->hasMany(Account::class);
    }

    public function paymentMethodSettings(): HasMany
    {
        return $this->hasMany(PaymentMethodSetting::class, 'bot_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'bot_id');
    }

    public function userWallets(): HasMany
    {
        return $this->hasMany(UserWallet::class, 'bot_id');
    }
}
