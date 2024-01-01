<?php

use App\Services\Account\AccountException;

return [
    AccountException::ORDER_NOT_FOUND => 'سفارش مورد نظر یافت نشد',
    AccountException::INVALID_ORDER_STATUS => 'امکان اعمال تغییرات در وضعیت کنونی سفارش وجود ندارد',
];
