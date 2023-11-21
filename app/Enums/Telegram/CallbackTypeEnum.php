<?php

namespace App\Enums\Telegram;

enum CallbackTypeEnum: string
{
    case ChangePage = 'cp';
    case ChangeStatus = 'cs';
    case Prompt = 'pr';
}
