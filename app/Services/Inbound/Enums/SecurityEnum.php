<?php

namespace App\Services\Inbound\Enums;

use App\Services\Inbound\SecurityDto\RealityDto;
use App\Services\Inbound\SecurityDto\TlsDto;
use App\Services\Inbound\SecurityDto\XtlsDto;

enum SecurityEnum: string
{
    case Reality = 'reality';
    case Tls = 'tls';
    case Xtls = 'xtls';
    case None = 'none';

    public function getDtoClass(): ?string
    {
        return match ($this) {
            self::Reality => RealityDto::class,
            self::Tls => TlsDto::class,
            self::Xtls => XtlsDto::class,
            self::None => null
        };
    }
}
