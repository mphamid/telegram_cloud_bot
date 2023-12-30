<?php

namespace App\Services\Inbound\TlsDto;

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
}
