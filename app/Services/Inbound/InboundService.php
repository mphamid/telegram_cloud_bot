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

    /**
     * @return void
     * @throws \Exception
     */
    public function getLink()
    {
        $inboundDto = new InboundDto($this->inbound->toArray());
        $inboundDto->setServer($this->inbound->server);
        dump($inboundDto->makeLink('hamid-hamid-hamid','testRemark'));
//        $streamSetting->network
    }

}
