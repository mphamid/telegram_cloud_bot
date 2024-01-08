<?php

namespace App\Enums;

enum TransactionTypeEnum: string
{
    case createAccount = 'create_account';
    case chargeAccount = 'charge_account';
    case chargeWallet = 'charge_wallet';

    public function title()
    {
        return __('transaction_type.' . $this->value);
    }
}
