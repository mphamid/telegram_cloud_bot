<?php

namespace App\Services\Inbound;

use App\Models\Account;
use Exception;

class InboundService
{
    private Account $account;

    /**
     * @return void
     *
     * @throws Exception
     */
    public function getLink()
    {
        $inboundDto = (new InboundDto())->setAccount($this->account);
        dump($inboundDto->makeLink());
        //        $streamSetting->network
    }

    public function setAccount(Account $account): static
    {
        $this->account = $account;

        return $this;
    }
}
