<?php

namespace App\Services\Inbound;


use App\Services\Inbound\NetworkDto\GrpcDto;
use App\Services\Inbound\NetworkDto\KcpDto;
use App\Services\Inbound\NetworkDto\TcpDto;
use App\Services\Inbound\NetworkDto\WsDto;
use App\Services\Inbound\TlsDto\RealityDto;
use App\Services\Inbound\TlsDto\TlsDto;
use App\Services\Inbound\TlsDto\XtlsDto;
use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setServerName(string $serverName)
 * @method $this setSni(string $sni)
 * @method string getServerName()
 * @method string getSni()
 */
class InboundDto extends BaseDto
{
    protected string $remark;
    protected bool $enable;
    protected int $expiryTime;
    protected ?string $clientStats;
    protected string $listen;
    protected int $port;
    protected string $protocol;
    protected string $streamSettings;
    protected GrpcDto|KcpDto|TcpDto|WsDto $transmission;
    protected null|RealityDto|TlsDto|XtlsDto $security;
}
