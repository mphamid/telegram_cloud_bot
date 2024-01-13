<?php

namespace App\Enums;

enum SpentCreditTypeEnum: string
{
    case ChargeWallet = 'charge_wallet';
    case ChargeAccount = 'charge_account';
    case CreateAccount = 'create_account';
}
