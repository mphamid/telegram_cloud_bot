<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BotUser extends Model
{
    use HasFactory;
    public $incrementing = false;
    public $timestamps = false;
    protected $table = 'bot_user';
    protected $fillable = [
        'bot_id',
        'user_id',
        'callback_query_id',
        'last_payment_state',
        'last_state',
        'last_state_time',
        'prompt_message_id',
        'menu_message_id',
        'is_active',
    ];
}
