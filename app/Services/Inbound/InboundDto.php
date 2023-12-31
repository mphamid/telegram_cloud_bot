<?php

namespace App\Services\Inbound;


use App\Models\Server;
use App\Services\Inbound\Enums\ProtocolEnum;
use App\Services\Inbound\Enums\SecurityEnum;
use App\Services\Inbound\Enums\TransmissionEnum;
use App\Services\Inbound\SecutiryDto\RealityDto;
use App\Services\Inbound\SecutiryDto\TlsDto;
use App\Services\Inbound\SecutiryDto\XtlsDto;
use App\Services\Inbound\TransmissionDto\GrpcDto;
use App\Services\Inbound\TransmissionDto\KcpDto;
use App\Services\Inbound\TransmissionDto\TcpDto;
use App\Services\Inbound\TransmissionDto\WsDto;
use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setRemark(string $remark)
 * @method $this setEnable(bool $enable)
 * @method $this setListen(string $listen)
 * @method $this setPort(int $port)
 * @method $this setProtocol(ProtocolEnum $protocol)
 * @method $this
 * @method $this setTransmission(GrpcDto|KcpDto|TcpDto|WsDto $transmission)
 * @method $this setSecurity(null|RealityDto|TlsDto|XtlsDto $security)
 * @method string getRemark()
 * @method bool getEnable()
 * @method string getListen()
 * @method int getPort()
 * @method ProtocolEnum getProtocol()
 * @method string getStreamSettings()
 * @method GrpcDto|KcpDto|TcpDto|WsDto getTransmission()
 * @method null|RealityDto|TlsDto|XtlsDto getSecurity()
 */
class InboundDto extends BaseDto
{
    protected string $remark;
    protected bool $enable;
    protected ?string $clientStats;
    protected string $listen;
    protected int $port;
    protected ProtocolEnum $protocol;
    protected string $streamSettings;
    protected GrpcDto|KcpDto|TcpDto|WsDto $transmission;
    protected null|RealityDto|TlsDto|XtlsDto $security;
    private Server $server;
    private ?TransmissionEnum $transmissionEnum;
    private ?SecurityEnum $securityEnum;

    public function __construct(array $dataArray = null, bool $throwException = false)
    {
        $this->remark = $dataArray['remark'];
        $this->enable = $dataArray['enable'];
        $this->listen = $dataArray['listen'];
        $this->port = $dataArray['port'];
        $this->protocol = (ProtocolEnum::from($dataArray['protocol']));
        $this->setStreamSettings($dataArray['stream_settings']);
    }

    public function setStreamSettings(string $streamSettings)
    {
        $this->streamSettings = $streamSettings;
        $streamSettingsJson = json_decode($streamSettings, true);

        $this->transmissionEnum = TransmissionEnum::tryFrom($streamSettingsJson['network']);
        if (is_null($this->transmissionEnum)) {
            throw new \Exception('transmission ' . $streamSettingsJson['network'] . ' not supported');
        }
        $transmissionNameSpace = $this->transmissionEnum->getDtoClass();
        $this->transmission = new $transmissionNameSpace($streamSettingsJson[$this->transmissionEnum->value . 'Settings']);
        if ($this->transmissionEnum == TransmissionEnum::GRPC) {
            $this->transmission->setGrpcSecurity($streamSettingsJson['security']);
        }

        $this->securityEnum = SecurityEnum::tryFrom($streamSettingsJson['security']);
        if (is_null($this->securityEnum)) {
            throw new \Exception('security protocol ' . $streamSettingsJson['security'] . ' not supported');
        }
        $securityNameSpace = $this->securityEnum->getDtoClass();
        $this->security = is_null($securityNameSpace) ? $securityNameSpace :
            new $securityNameSpace($streamSettingsJson[$this->securityEnum->value . 'Settings']);

        return $this;
    }

    public function makeLink($uniqId, string $remark = null): ?string
    {
        if (!isset($this->protocol) || is_null($this->protocol)) {
            return null;
        }
        switch ($this->protocol) {
            case ProtocolEnum::Trojan:
                return $this->trojanLinkMaker($uniqId, $remark);
            case ProtocolEnum::Vless:
                return $this->vlessLinkMaker($uniqId, $remark);
            case ProtocolEnum::Vmess:
                return $this->vmessLinkMaker($uniqId, $remark);
        };
        return null;
    }

    private function decodeLink($uniqId, array $parameters, $remark): string
    {
        $generalQuery = [
            'type' => $this->transmissionEnum->value,
            'security' => $this->securityEnum->value
        ];
        $host = $this->server->address . ':' . $this->server->port;
        return $this->protocol->value . '://' . $uniqId . '@' . $host . http_build_query(array_merge($generalQuery, $parameters)) . '#' . $remark;
    }

    private function encodeLink(array $parameters): string
    {
        return $this->protocol->value . '://' .base64_encode(json_encode($parameters, JSON_UNESCAPED_SLASHES, JSON_PRETTY_PRINT));
    }

    public function trojanLinkMaker($uniqId, $remark): string
    {
        $returnArray = [];
        return $this->decodeLink($uniqId, $returnArray, $remark);
    }

    public function vlessLinkMaker($uniqId, $remark): string
    {
        $returnArray = [];
        return $this->decodeLink($uniqId, $returnArray, $remark);
    }

    public function vmessLinkMaker($uniqId, $remark): string
    {
        $returnArray = [
            "v" => "2",
            "ps" => $remark,
            "add" => $this->server->address,
            "port" => $this->server->port,
            "id" => $uniqId,
            "aid" => 0,
            "net" => $this->transmissionEnum->value,
            "type" => $this->transmissionEnum == TransmissionEnum::KCP ? $this->transmission->getType() : "none",
            "host" => $this->server->address,
            "path" => empty($this->transmission->getPath()) ? '/' : $this->transmission->getPath(),
            "tls" => $this->securityEnum->value
        ];
        if ($this->transmission->getHeaderType() == 'http') {
            $returnArray['path'] = "/";
            $returnArray['type'] = 'http';
            $returnArray['host'] = $this->server->address;
        }
        if ($this->transmissionEnum == TransmissionEnum::GRPC) {
            if(!is_null($this->security)){
                if (!empty($this->security->getAlpn())) {
                    $returnArray['alpn'] = $this->security->getAlpn();
                }
                if (!empty($this->security->getServerName())) {
                    $returnArray['path'] = $this->security->getServerName();
                }
            }
            $returnArray['type'] = $this->transmission->getGrpcSecurity();
            $returnArray['scy'] = 'auto';
        }
        if ($this->transmissionEnum == TransmissionEnum::KCP && !empty($this->transmission->getSeed())) {
            $returnArray['path'] = $this->transmission->getSeed();
        }
        if (!is_null($this->security) && !empty($this->security->getSni())) {
            $returnArray['sni'] = $this->security->getSni();
        }

        return $this->encodeLink($returnArray);
    }

    public function setServer(Server $server)
    {
        $this->server = $server;
    }
}
