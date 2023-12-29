<?php

namespace App\Services\Inbound\NetworkDto;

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
}
