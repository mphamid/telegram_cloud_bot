<?php

namespace App\Services\Inbound\SecutiryDto;


use Illuminate\Support\Arr;
use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setServerName(string $serverName)
 * @method $this setSni(string $sni)
 * @method $this setAlpn(string $alpn)
 * @method string getServerName()
 * @method string getSni()
 * @method string getAlpn()
 */
class TlsDto extends BaseDto
{
    protected ?string $serverName = null;
    protected ?string $alpn = null;
    protected ?string $sni = null;


    public function __construct(array $dataArray = null, bool $throwException = false)
    {
        if(isset($dataArray['serverName'])){
            $this->serverName = $dataArray['serverName'];
        }
        if(isset($dataArray['alpn'])){
            $this->alpn = $dataArray['alpn'];
        }
        if(isset($dataArray['settings']['serverName'])){
            $this->sni = $dataArray['settings']['serverName'];
        }
    }
}
