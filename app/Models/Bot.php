<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $name
 * @property string $username
 * @property string $token
 * @property bool|integer $is_active
 */
class Bot extends Model
{
    use HasUlids;

    protected $fillable = ['name', 'username', 'token', 'is_active'];

    public function users()
    {
        return $this->belongsToMany(User::class)->withPivot('last_state', 'is_active', 'prompt_message_id', 'menu_message_id');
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
}
