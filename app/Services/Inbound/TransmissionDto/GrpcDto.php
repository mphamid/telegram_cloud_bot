<?php

namespace App\Services\Inbound\TransmissionDto;

use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setServiceName(string $serviceName)
 * @method $this setMultiMode(bool $multiMode)
 * @method string getServiceName()
 * @method bool|null getMultiMode()
 */
class GrpcDto extends BaseDto
{

    protected string $serviceName;

    protected ?bool $multiMode = null;

    public function __construct(?array $dataArray = null, bool $throwException = false)
    {
        $this->serviceName = $dataArray['serviceName'];
        if (isset($dataArray['multiMode'])) {
            $this->multiMode = $dataArray['multiMode'];
        }
    }
}
