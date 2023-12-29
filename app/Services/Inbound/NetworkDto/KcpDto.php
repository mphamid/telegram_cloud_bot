<?php

namespace App\Services\Inbound\NetworkDto;

use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setType(string $type)
 * @method $this setSeed(string $seed)
 * @method string getType()
 * @method string getSeed()
 */
class KcpDto extends BaseDto
{
    protected string $type;
    protected string $seed;
}
