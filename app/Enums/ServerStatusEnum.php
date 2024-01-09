<?php

namespace App\Enums;

enum ServerStatusEnum: string
{
    case Active = 'active';
    case Deactivate = 'deactivate';
    case Disable = 'disable';
    case WrongData = 'wrong_data';

    public function title()
    {
        return __('server_status.' . $this->value);
    }
}
