<?php

namespace App\Services\Wallet;

use Symfony\Component\HttpFoundation\Response;
use mphamid\ServiceRepository\ServiceException;

class WalletException extends ServiceException
{
    public const NEW_ERROR = 'new_error';

    public function configureExceptions()
    {
        $this->addException(self::NEW_ERROR, Response::HTTP_BAD_REQUEST, 'this is a test exception');
    }
}
