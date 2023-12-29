<?php

namespace App\Services\Inbound;

use App\Models\ServerInbound;

class InboundService
{
    private ServerInbound $inbound;

    public function setInbound(ServerInbound $inboundData)
    {
        $this->inbound = $inboundData;
        return $this;
    }

    public function getLink()
    {
        $streamSetting = json_decode($this->inbound->stream_settings);
//        $streamSetting->network
    }

}
