<?php

namespace App\Services\Wallet;

use mphamid\ServiceRepository\ServiceException;
use Symfony\Component\HttpFoundation\Response;

class WalletException extends ServiceException
{
    public const EMPTY_CREDIT_AMOUNT = 'empty_credit_amount';

    public function configureExceptions()
    {
        $this->addException(self::EMPTY_CREDIT_AMOUNT, Response::HTTP_BAD_REQUEST, 'empty credit amount');
    }
}
