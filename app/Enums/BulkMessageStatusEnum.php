<?php

namespace App\Enums;

enum BulkMessageStatusEnum: string
{
    case Init = 'init';
    case Prepare = 'prepare';
    case Sending = 'sending';
    case Completed = 'completed';

    public function title()
    {
        return __('bulk_message_status.' . $this->value);
    }
}
