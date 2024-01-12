<?php

namespace App\Enums\PaymentMethod;

enum Cart2CartEnum: string
{
    case Activation = 'c2c_activation';
    case BuyMessage = 'c2c_buy_message';
    case RevievedPhotoMessage = 'c2c_revieved_photo_message';

    public function minimal_variable_name(): string
    {
        return match ($this) {
            self::Activation => 'a',
            self::BuyMessage => 'b',
            self::RevievedPhotoMessage => 'r'
        };
    }

    public function title()
    {
        return __('pages.payment_list.cart_to_cart.' . $this->value);
    }
}
