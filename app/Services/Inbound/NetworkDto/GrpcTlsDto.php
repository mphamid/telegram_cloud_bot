<?php

namespace App\Services\Inbound\NetworkDto;


/**
 * @method $this setAlpn(string $alpn)
 * @method $this setSni(string $sni)
 * @method string getAlpn()
 * @method string getSni()
 */
class GrpcTlsDto extends GrpcDto
{
    protected string $alpn;
    protected ?string $sni;
}
