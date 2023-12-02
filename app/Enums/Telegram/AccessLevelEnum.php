<?php

namespace App\Enums\Telegram;

enum AccessLevelEnum: string
{
    case Admin = 'admin';
    case Reseller = 'reseller';
    case Client = 'client';
}
