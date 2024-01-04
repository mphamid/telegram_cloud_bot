<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class AccountUsageLog extends Model
{
    use HasUlids;

    protected $fillable = [
        'account_id',
        'upload_bandwidth',
        'download_bandwidth',
        'checked_timestamp',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class);
    }
}
