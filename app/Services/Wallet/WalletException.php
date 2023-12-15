<?php

namespace App\Services\Wallet;

use Symfony\Component\HttpFoundation\Response;
use mphamid\ServiceRepository\ServiceException;

class WalletException extends ServiceException
{
    public const EMPTY_CREDIT_AMOUNT = 'empty_credit_amount';

    public function configureExceptions()
    {
        $this->addException(self::EMPTY_CREDIT_AMOUNT, Response::HTTP_BAD_REQUEST, 'empty credit amount');
    }
}
