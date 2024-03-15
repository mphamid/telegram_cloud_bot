<?php

namespace App\Enums\PaymentMethodVariable;

enum Cart2CartEnum: string
{
    case Activation = 'c2c_activation';
    case BuyMessage = 'c2c_buy_message';
    case ReceivedPhotoMessage = 'c2c_received_photo_message';
    case CardNumber = 'c2c_card_number';

    public function minimal_variable_name(): string
    {
        return match ($this) {
            self::Activation => 'a',
            self::BuyMessage => 'b',
            self::ReceivedPhotoMessage => 'r',
            self::CardNumber => 'cn'
        };
    }

    public function title()
    {
        return __('pages.cart_to_cart.' . $this->value);
    }
}
