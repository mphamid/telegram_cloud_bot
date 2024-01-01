<?php

namespace App\Models;

use App\Enums\SpentCreditTypeEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpentBotCredit extends Model
{
    use HasFactory;

    protected $fillable = ['server_id', 'bot_id', 'user_id', 'credit', 'profit', 'type', 'withdraw_by_admin'];

    protected $casts = [
        'type' => SpentCreditTypeEnum::class,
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
}
