<?php

namespace App\Services\Server;

use App\DTO\Telegram\ServerInfoDto;
use App\Models\Account;
use App\Models\Server;
use Illuminate\Support\Str;

abstract class PanelAbstract
{
    protected ServerInfoDto $serverInfo;

    /**
     * @return $this
     */
    public function setServerInfo(ServerInfoDto $serverInfo): static
    {
        $this->serverInfo = $serverInfo;

        return $this;
    }

    /**
     * @return $this
     */
    public function setServer(Server $server): static
    {
        $this->serverInfo = (new ServerInfoDto())->setServer($server);

        return $this;
    }

    protected function getNewKey(): string
    {
        do {
            $key = Str::random(10);
        } while (Account::where('key', $key)->first());

        return $key;
    }

    protected function getNewSubId(): string
    {
        return Str::random(16);
    }
}
