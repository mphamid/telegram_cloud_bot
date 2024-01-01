<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServerInbound extends Model
{
    use HasFactory;

    protected $fillable = [
        'server_id',
        'inbound_id',
        'remark',
        'enable',
        'listen',
        'port',
        'protocol',
        'stream_settings',
        'sniffing',
    ];

    public function server()
    {
        return $this->belongsTo(Server::class);
    }
}
