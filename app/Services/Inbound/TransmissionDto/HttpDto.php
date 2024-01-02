<?php

namespace App\Services\Inbound\TransmissionDto;

use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setPath(string $path)
 * @method $this setHost(string $host)
 * @method string getPath()
 * @method string getHost()
 */
class HttpDto extends BaseDto
{
    protected string $path;
    protected string $host;

    public function __construct(?array $dataArray = null, bool $throwException = false)
    {
        $this->path = $dataArray['path'];
        $this->host = implode(',', $dataArray['host']);
    }
}
