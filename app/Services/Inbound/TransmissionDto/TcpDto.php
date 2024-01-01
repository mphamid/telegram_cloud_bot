<?php

namespace App\Services\Inbound\TransmissionDto;

use Illuminate\Support\Arr;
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

    protected ?string $path;

    protected ?string $host;

    public function __construct(?array $dataArray = null, bool $throwException = false)
    {
        $this->headerType = $dataArray['header']['type'];
        if ($this->headerType != 'none') {
            $this->path = Arr::first($dataArray['header']['request']['path']);
        }
        if (isset($dataArray['header']['request']['headers']['Host']) &&
            is_array($dataArray['header']['request']['headers']['Host'])) {
            $this->host = Arr::first($dataArray['header']['request']['headers']['Host']);
        }
    }
}
