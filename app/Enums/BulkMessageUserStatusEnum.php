<?php

namespace App\Enums;

enum BulkMessageUserStatusEnum: string
{
    case Init = 'init';
    case Success = 'success';
    case Failed = 'failed';

    public function title()
    {
        return __('bulk_message_status.' . $this->value);
    }
}
