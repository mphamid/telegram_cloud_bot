<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BulkMessageUser extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = [
        'bulk_message_id',
        'bot_id',
        'user_id',
        'message_id',
        'status'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function bot()
    {
        return $this->belongsTo(Bot::class);
    }

    public function bulkMessage()
    {
        return $this->belongsTo(BulkMessage::class);
    }
}
