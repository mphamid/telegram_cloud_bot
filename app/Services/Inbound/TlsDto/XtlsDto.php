<?php

namespace App\Services\Inbound\TlsDto;


use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setServerName(string $serverName)
 * @method $this setSni(string $sni)
 * @method $this setAlpn(string $alpn)
 * @method string getServerName()
 * @method string getSni()
 * @method string getAlpn()
 */
class XtlsDto extends TlsDto
{
    protected string $serverName;
    protected string $sni;
    protected string $alpn;
}
