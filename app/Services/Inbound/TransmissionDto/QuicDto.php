<?php

namespace App\Services\Inbound\TransmissionDto;

use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setQuicSecurity(string $quicSecurity)
 * @method $this setKey(string $key)
 * @method $this setHeaderType(string $headerType)
 * @method string getQuicSecurity()
 * @method string getKey()
 * @method string getHeaderType()
 */
class QuicDto extends BaseDto
{
    protected string $quicSecurity;
    protected string $key;
    protected string $headerType;

    public function __construct(?array $dataArray = null, bool $throwException = false)
    {
        $this->quicSecurity = $dataArray['security'];
        $this->key = $dataArray['key'];
        $this->headerType = $dataArray['header']['type'];
    }
}
