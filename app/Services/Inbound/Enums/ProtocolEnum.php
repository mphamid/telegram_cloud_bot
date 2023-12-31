<?php

namespace App\Services\Inbound\Enums;

enum ProtocolEnum: string
{
    case Trojan = 'trojan';
    case Vless = 'vless';
    case Vmess = 'vmess';
}
