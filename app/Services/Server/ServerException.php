<?php

namespace App\Services\Server;

use mphamid\ServiceRepository\ServiceException;
use Symfony\Component\HttpFoundation\Response;

class ServerException extends ServiceException
{
    public const CANT_LOGIN_TO_SERVER = 'cant_login_to_server';

    public function configureExceptions()
    {
        $this->addException(self::CANT_LOGIN_TO_SERVER, Response::HTTP_BAD_REQUEST, 'can\'t login to server');
    }
}
