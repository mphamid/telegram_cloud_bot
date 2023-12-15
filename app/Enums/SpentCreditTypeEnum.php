<?php

namespace App\Enums;

enum SpentCreditTypeEnum: string
{
    case ChargeAccount = 'charge';
    case CreateAccount = 'create';
}
