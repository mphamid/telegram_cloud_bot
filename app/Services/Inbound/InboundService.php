<?php

namespace App\Services\Inbound;

use App\Models\Account;
use Exception;

class InboundService
{
    private Account $account;

    /**
     * @return string
     * @throws Exception
     */
    public function getLink(): string
    {
        $inboundDto = (new InboundDto())->setAccount($this->account);
        $this->account->link = $inboundDto->makeLink().'-'.$this->account->user->account_id;
        $this->account->save();

        return $this->account->link;
    }

    public function setAccount(Account $account): static
    {
        $this->account = $account;

        return $this;
    }
}
