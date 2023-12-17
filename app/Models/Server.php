<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Server extends Model
{
    use HasUlids;

    protected $fillable = [
        'name',
        'show_title',
        'ip_address',
        'port',
        'username',
        'password',
        'panel',
        'is_active',
        'payment_cycle',
        'payment_price'
    ];

    public function bots()
    {
        return $this->belongsToMany(Bot::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
