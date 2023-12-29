<?php
namespace App\Services\Inbound\NetworkDto;

use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setHeaderType(string $headerType)
 * @method $this setPath(string $path)
 * @method $this setHost(string $host)
 * @method string getHeaderType()
 * @method string getPath()
 * @method string getHost()
 */
class TcpDto extends BaseDto
{
    protected string $headerType;
    protected string $path;
    protected string $host;
}
