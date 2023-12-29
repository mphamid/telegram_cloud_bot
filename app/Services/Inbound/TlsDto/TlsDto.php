<?php

namespace App\Services\Inbound\TlsDto;


use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setServerName(string $serverName)
 * @method $this setSni(string $sni)
 * @method string getServerName()
 * @method string getSni()
 */
class TlsDto extends BaseDto
{
    protected string $serverName;
    protected string $sni;
}
