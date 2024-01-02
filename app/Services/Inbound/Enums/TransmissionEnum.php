<?php

namespace App\Services\Inbound\Enums;

use App\Services\Inbound\TransmissionDto\GrpcDto;
use App\Services\Inbound\TransmissionDto\HttpDto;
use App\Services\Inbound\TransmissionDto\KcpDto;
use App\Services\Inbound\TransmissionDto\QuicDto;
use App\Services\Inbound\TransmissionDto\TcpDto;
use App\Services\Inbound\TransmissionDto\WsDto;

enum TransmissionEnum: string
{
    case TCP = 'tcp';
    case WS = 'ws';
    case GRPC = 'grpc';
    case KCP = 'kcp';
    case QUIC = 'quic';
    case HTTP = 'http';

    public function getDtoClass(): string
    {
        return match ($this) {
            self::TCP => TcpDto::class,
            self::WS => WsDto::class,
            self::GRPC => GrpcDto::class,
            self::KCP => KcpDto::class,
            self::QUIC => QuicDto::class,
            self::HTTP => HttpDto::class,
        };
    }
}
