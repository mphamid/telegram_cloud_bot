<?php

namespace App\Services\Inbound\TransmissionDto;

class WsDto extends TcpDto
{
    public function __construct(?array $dataArray = null, bool $throwException = false)
    {
        if (isset($dataArray['header']['type'])) {
            $this->headerType = $dataArray['header']['type'];
        }
        $this->path = $dataArray['path'];
        if (isset($dataArray['headers']['Host'])) {
            $this->host = $dataArray['headers']['Host'];
        }
    }
}
