<?php

namespace App\Enums;

enum BulkMessageTypeEnum: string
{
    case All = 'ALL';
    case BotUsers = 'bot_users';
    case ServerUsers = 'server_users';

    public function title()
    {
        return __('bulk_message_type.' . $this->value);
    }
}
