<?php

namespace App\Services\Inbound\SecurityDto;

use Illuminate\Support\Arr;
use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setFingerprint(string $fingerprint)
 * @method $this setSpiderX(string $spiderX)
 * @method $this setPublicKey(string $publicKey)
 * @method $this setSni(string $sni)
 * @method $this setSid(string $sid)
 * @method string getFingerprint()
 * @method string getSpiderX()
 * @method string getPublicKey()
 * @method string getSni()
 * @method string getSid()
 */
class RealityDto extends BaseDto
{
    protected string $fingerprint;

    protected string $spiderX;

    protected string $publicKey;

    protected string $sni;

    protected string $sid;

    public function __construct(?array $dataArray = null, bool $throwException = false)
    {
        $this->fingerprint = $dataArray['settings']['fingerprint'];
        $this->spiderX = $dataArray['settings']['spiderX'];
        $this->publicKey = $dataArray['settings']['publicKey'];
        $this->sni = Arr::first($dataArray['serverNames']);
        $this->sid = Arr::first($dataArray['shortIds']);
    }
}
