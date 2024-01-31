<?php

namespace App\Models;

use App\Enums\BulkMessageStatusEnum;
use App\Enums\BulkMessageTypeEnum;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BulkMessage extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = ['text', 'send_date', 'progress', 'type', 'status'];

    protected $casts = [
        'type' => BulkMessageTypeEnum::class,
        'status' => BulkMessageStatusEnum::class,
        'date' => 'date',
    ];

    public function receiverUser()
    {
        return $this->hasMany(BulkMessageUser::class);
    }

    public function sendTo()
    {
        return $this->morphTo('send_to');
    }
}
