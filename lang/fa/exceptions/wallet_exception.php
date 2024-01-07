<?php

use App\Services\Wallet\WalletException;

return [
    WalletException::PLEASE_ENTER_AMOUNT => 'کسر موجودی بات بدون وارد کردن مقدار امکان پذیر نیست.',
    WalletException::NOT_ENOUGH_BOT_CREDIT => 'برای انجام این عملیات اعتبار کافی موجود نیست.',
    WalletException::NOT_ENOUGH_USER_CREDIT => 'حساب شما به اندازه کافی اعتبار ندارد لطفا موجودی ولت خود را شارژ کنید.',
];
