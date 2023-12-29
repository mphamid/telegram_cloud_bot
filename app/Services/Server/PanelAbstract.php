<?php

namespace App\Services\Server;

use App\DTO\Telegram\ServerInfoDto;
use App\Models\Account;
use Illuminate\Support\Str;

abstract class PanelAbstract
{
    protected ServerInfoDto $serverInfo;

    public function setServer(ServerInfoDto $serverInfo): static
    {
        $this->serverInfo = $serverInfo;
        return $this;
    }

    protected function getNewKey()
    {
        do {
            $key = Str::random(10);
        } while (Account::where('key', $key)->first());
        return $key;
    }

    protected function getNewSubId()
    {
        return Str::random(16);
    }
}
