<?php

namespace App\Enums\PaymentMethod;

enum Cart2CartEnum: string
{
    case Activation = 'c2c_activation';
    case BuyMessage = 'c2c_buy_message';
    case RevievedPhotoMessage = 'c2c_revieved_photo_message';
}
