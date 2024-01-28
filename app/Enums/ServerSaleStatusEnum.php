<?php

namespace App\Enums;

enum ServerSaleStatusEnum: string
{
    case Active = 'active';
    case Deactivate = 'deactivate';

    public function title()
    {
        return __('server_sale_status.' . $this->value);
    }
}
