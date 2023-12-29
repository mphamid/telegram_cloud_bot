<?php

namespace App\DTO\Telegram;

use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setId(string $id)
 * @method $this setBaseUrl(string $baseUrl)
 * @method $this setUsername(string $username)
 * @method $this setPassword(string $password)
 * @method $this setInboundId(int $inboundId)
 * @method string getId()
 * @method string getBaseUrl()
 * @method string getUsername()
 * @method string getPassword()
 * @method string getAccountBandwidth()
 * @method int getInboundId()
 */
class ServerInfoDto extends BaseDto
{
    protected string $id;
    protected string $baseUrl;
    protected string $username;
    protected string $password;
    protected int $accountBandwidth;
    protected int $inboundId;

    public function setAccountBandwidth($bandwidth): static
    {
        $this->accountBandwidth = $bandwidth * 1024 * 1024;
        return $this;
    }
}
