<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Account extends Model
{
    use HasUlids;

    protected $fillable = [
        'title',
        'client_id',
        'key',
        'inbound_id',
        'server_id',
        'bot_id',
        'user_id',
        'link',
        'is_active',
        'payment_cycle',
        'paid_bandwidth',
        'unpaid_bandwidth',
        'last_alert_time',
    ];

    public function server()
    {
        return $this->belongsTo(Server::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function bot()
    {
        return $this->belongsTo(Bot::class);
    }

    public function inbound()
    {
        return $this->belongsTo(ServerInbound::class, 'inbound_id', 'inbound_id')
            ->where('server_id', $this->server_id);
    }

    public function transactions(): morphMany
    {
        return $this->morphMany(WalletTransaction::class, 'applicator');
    }
}
