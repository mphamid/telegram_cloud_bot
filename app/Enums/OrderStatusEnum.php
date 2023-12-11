<?php

namespace App\Enums;

enum OrderStatusEnum: string
{
    case Pending = 'pending';
    case ServerUnavaileble = 'server_unavaileble';
    case InsufficientBalance = 'insufficient_balance';
    case Paid = 'paid';

    public function title(): string
    {
        return __('telegram.order_status.' . $this->value);
    }
}
