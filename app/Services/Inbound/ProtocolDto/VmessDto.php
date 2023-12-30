<?php

namespace App\Services\Inbound\ProtocolDto;


use App\Services\Inbound\InboundDto;

class VmessDto extends InboundDto
{
    protected string $protocol = 'vmess';
}
