<?php

namespace App\Services\Inbound\TransmissionDto;

use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setType(string $type)
 * @method $this setSeed(string $seed)
 * @method string getType()
 * @method string getSeed()
 */
class KcpDto extends BaseDto
{
    protected string $headerType;

    protected string $seed;

    public function __construct(?array $dataArray = null, bool $throwException = false)
    {
        $this->headerType = $dataArray['header']['type'];
        $this->seed = $dataArray['seed'];
    }
}
