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

}
