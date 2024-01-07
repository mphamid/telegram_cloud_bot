<?php

namespace App\Services\Wallet;

use mphamid\ServiceRepository\ServiceException;
use Symfony\Component\HttpFoundation\Response;

class WalletException extends ServiceException
{
    public const PLEASE_ENTER_AMOUNT = 'please_enter_amount';
    public const NOT_ENOUGH_BOT_CREDIT = 'not_enough_bot_credit';
    public const NOT_ENOUGH_USER_CREDIT = 'not_enough_user_credit';

    public function configureExceptions()
    {
        $this->addException(self::PLEASE_ENTER_AMOUNT, Response::HTTP_BAD_REQUEST, 'please enter amount');
        $this->addException(self::NOT_ENOUGH_BOT_CREDIT, Response::HTTP_BAD_REQUEST, 'not enough bot credit');
        $this->addException(self::NOT_ENOUGH_USER_CREDIT, Response::HTTP_BAD_REQUEST, 'not enough user credit');
    }
}
