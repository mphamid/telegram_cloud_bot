<?php

namespace App\Services\Inbound\TransmissionDto;

use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setGrpcSecurity(string $grpcSecurity)
 * @method $this setServiceName(string $serviceName)
 * @method string getGrpcSecurity()
 * @method string getServiceName()
 */
class GrpcDto extends BaseDto
{
    protected string $grpcSecurity;
    protected string $serviceName;

    public function __construct(array $dataArray = null, bool $throwException = false)
    {
        $this->serviceName = $dataArray['serviceName'];
    }
}
