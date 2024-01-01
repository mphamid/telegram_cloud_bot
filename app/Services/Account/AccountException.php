<?php

namespace App\Services\Account;

use mphamid\ServiceRepository\ServiceException;
use Symfony\Component\HttpFoundation\Response;

class AccountException extends ServiceException
{
    public const INVALID_ORDER_STATUS = 'invalid_order_status';

    public const ORDER_NOT_FOUND = 'order_not_found';

    public function configureExceptions(): void
    {
        $this->addException(self::INVALID_ORDER_STATUS, Response::HTTP_BAD_REQUEST, 'invalid order status');
        $this->addException(self::ORDER_NOT_FOUND, Response::HTTP_BAD_REQUEST, 'order not found');
    }
}
