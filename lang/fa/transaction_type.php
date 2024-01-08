<?php

use App\Enums\TransactionTypeEnum;

return [
    TransactionTypeEnum::createAccount->value => 'ساخت اکانت',
    TransactionTypeEnum::chargeAccount->value => 'شارژ اکانت',
    TransactionTypeEnum::chargeWallet->value => 'شارژ کیف پول',
];
