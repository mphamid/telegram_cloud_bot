<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BotCreditLog extends Model
{
    use HasFactory;

    protected $fillable = ['bot_id', 'credit', 'description'];

    public function bot()
    {
        return $this->belongsTo(Bot::class);
    }
}
