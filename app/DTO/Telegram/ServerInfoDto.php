<?php

namespace App\DTO\Telegram;

use App\Models\Server;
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
 * @method int getPaymentCycle()
 */
class ServerInfoDto extends BaseDto
{
    protected string $id;

    protected string $baseUrl;

    protected string $username;

    protected string $password;

    protected int $accountBandwidth;

    protected int $paymentCycle;

    protected int $inboundId;

    public function setServer(Server $server): static
    {
        $this->id = $server->id;
        $this->username = $server->username;
        $this->password = $server->password;
        $this->paymentCycle = $server->payment_cycle;
        $this->setAccountBandwidth($server->payment_cycle);
        $this->baseUrl = $server->address . ':' . $server->port;
        $this->inboundId = $server->inbound_id;

        return $this;
    }

    public function setAccountBandwidth($bandwidth): static
    {
        $this->accountBandwidth = $bandwidth * 1024 * 1024;

        return $this;
    }
}
