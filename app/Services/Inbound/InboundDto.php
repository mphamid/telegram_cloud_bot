<?php

namespace App\Services\Inbound;

use App\Models\Account;
use App\Models\Server;
use App\Models\ServerInbound;
use App\Services\Inbound\Enums\ProtocolEnum;
use App\Services\Inbound\Enums\SecurityEnum;
use App\Services\Inbound\Enums\TransmissionEnum;
use App\Services\Inbound\SecurityDto\RealityDto;
use App\Services\Inbound\SecurityDto\TlsDto;
use App\Services\Inbound\SecurityDto\XtlsDto;
use App\Services\Inbound\TransmissionDto\GrpcDto;
use App\Services\Inbound\TransmissionDto\HttpDto;
use App\Services\Inbound\TransmissionDto\KcpDto;
use App\Services\Inbound\TransmissionDto\QuicDto;
use App\Services\Inbound\TransmissionDto\TcpDto;
use App\Services\Inbound\TransmissionDto\WsDto;
use Exception;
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

    protected GrpcDto|KcpDto|TcpDto|WsDto|QuicDto|HttpDto $transmission;

    protected null|RealityDto|TlsDto|XtlsDto $security;

    private Server $server;

    private ?TransmissionEnum $transmissionEnum;

    private ?SecurityEnum $securityEnum;

    private ServerInbound $inbound;

    private ?Account $account;

    /**
     * @var mixed|string|null
     */
    private mixed $uniqId;

    /**
     * @throws Exception
     */
    public function __construct(?array $dataArray = null, bool $throwException = false)
    {
        if (!is_null($dataArray)) {
            $this->remark = $dataArray['remark'];
            $this->enable = $dataArray['enable'];
            $this->listen = $dataArray['listen'];
            $this->port = $dataArray['port'];
            $this->protocol = (ProtocolEnum::from($dataArray['protocol']));
            $this->setStreamSettings($dataArray['stream_settings']);
        }
    }

    /**
     * @return $this
     *
     * @throws Exception
     */
    public function setStreamSettings(string $streamSettings): static
    {
        $this->streamSettings = $streamSettings;
        $streamSettingsJson = json_decode($streamSettings, true);

        $this->transmissionEnum = TransmissionEnum::tryFrom($streamSettingsJson['network']);
        if (is_null($this->transmissionEnum)) {
            throw new Exception('transmission ' . $streamSettingsJson['network'] . ' not supported');
        }
        $transmissionNameSpace = $this->transmissionEnum->getDtoClass();
        $this->transmission = new $transmissionNameSpace($streamSettingsJson[$this->transmissionEnum->value . 'Settings']);

        $this->securityEnum = SecurityEnum::tryFrom($streamSettingsJson['security']);
        if (is_null($this->securityEnum)) {
            throw new Exception('security protocol ' . $streamSettingsJson['security'] . ' not supported');
        }
        $securityNameSpace = $this->securityEnum->getDtoClass();
        $this->security = is_null($securityNameSpace) ? $securityNameSpace :
            new $securityNameSpace($streamSettingsJson[$this->securityEnum->value . 'Settings']);

        return $this;
    }

    /**
     * @throws Exception
     */
    public function makeLink(?string $uniqId = null, ?string $remark = null): ?string
    {
        if (is_null($uniqId) && is_null($this->account)) {
            throw new Exception('please set account or enter uniq id');
        }
        $this->uniqId = !is_null($this->account) ? $this->account->key : $uniqId;
        if (!empty($remark)) {
            $this->remark = $remark;
        }
        if (!isset($this->protocol)) {
            return null;
        }

        return match ($this->protocol) {
            ProtocolEnum::Trojan => $this->trojanLinkMaker(),
            ProtocolEnum::Vless => $this->vlessLinkMaker(),
            ProtocolEnum::Vmess => $this->vmessLinkMaker(),
            default => null,
        };
    }

    public function trojanLinkMaker(): string
    {
        $returnArray = [
            'type' => $this->transmissionEnum->value,
            'security' => $this->securityEnum->value,
        ];
        $returnArray = array_merge($returnArray, $this->transmission->toArray());

        if ($this->transmission == TransmissionEnum::GRPC) {
            $returnArray['serviceName'] = $this->transmission->getServiceName();
            if ($this->securityEnum == SecurityEnum::Tls) {
                $returnArray['sni'] = $this->security?->getSni();
            }

            return $this->decodeLink($returnArray);
        }

        if ($this->transmission->getHeaderType() == 'http') {
            $returnArray['path'] = '/';
            $returnArray['host'] = $this->transmission->getHost();
        }
        if ($this->transmission == TransmissionEnum::TCP && $this->transmission->getHeaderType() == 'http') {
            $returnArray['headerType'] = 'http';
        }
        if (!empty($this->security?->getSni())) {
            $returnArray['sni'] = $this->security->getSni();
        }

        return $this->decodeLink($returnArray);
    }

    private function decodeLink(array $parameters): string
    {
        $generalQuery = [
            'type' => $this->transmissionEnum->value,
            'security' => $this->securityEnum->value,
        ];
        $hostPathInfo = pathinfo(empty($this->listen) ? $this->server->address : $this->listen);
        $host = $hostPathInfo['basename'] . ':' . $this->port;

        return $this->protocol->value . '://' . $this->account->client_id . '@' . $host . '?' . http_build_query(array_merge($parameters, $generalQuery)) . '#' . $this->remark . '-' . $this->uniqId;
    }

    public function vlessLinkMaker(): string
    {
        $returnArray = [
            'type' => $this->transmissionEnum->value,
            'security' => $this->securityEnum->value,
        ];
        $returnArray = array_merge($returnArray, $this->transmission->toArray());

        if ($this->transmission == TransmissionEnum::GRPC && $this->securityEnum != SecurityEnum::Reality) {
            $returnArray['serviceName'] = $this->transmission->getServiceName();
            if ($this->securityEnum == SecurityEnum::Tls) {
                $returnArray['sni'] = $this->security->getSni();
            }

            return $this->decodeLink($returnArray);
        }
        /*if (($this->transmission->getHeaderType() == 'http' && $this->transmission == TransmissionEnum::GRPC) ||
            ($this->transmissionEnum == TransmissionEnum::WS && !empty($this->transmission->getHost()))
        ) {
            $returnArray['path'] = '/';
            $returnArray['host'] = $this->transmission->getHost();
        }
        if ($this->transmission->getHeaderType() == 'http') {
            $returnArray['path'] = '/';
            $returnArray['headerType'] = 'http';
        }*/
        if ($this->securityEnum == SecurityEnum::Xtls && $this->transmission == TransmissionEnum::TCP) {
            $returnArray['flow'] = 'xtls-rprx-direct';
        }
        if ($this->securityEnum == SecurityEnum::Reality) {
            $returnArray['fp'] = $this->security->getFingerprint();
            $returnArray['pbk'] = $this->security->getPublicKey();
            $returnArray['sni'] = $this->security->getSni();
            $returnArray['sid'] = $this->security->getSid();
            $returnArray['spx'] = $this->security->getSpiderX();
        }
        if ($this->transmission == TransmissionEnum::TCP && $this->transmission->getHeaderType() == 'http') {
            $returnArray['headerType'] = 'http';
        }

        return $this->decodeLink($returnArray);
    }

    public function vmessLinkMaker(): string
    {
        $returnArray = [
            'v' => '2',
            'ps' => $this->remark . '-' . $this->uniqId,
            'add' => $this->listen,
            'port' => $this->port,
            'id' => $this->account->client_id,
            'net' => $this->transmissionEnum->value,
            'type' => $this->transmissionEnum == TransmissionEnum::KCP
                ? $this->transmission->getType()
                : ((empty($this->transmission->getMultiMode())) ? 'none' : 'multi'),
            'path' => empty($this->transmission->getPath())
                ? empty($this->transmission->getServiceName())
                    ? '/'
                    : $this->transmission->getServiceName()
                : $this->transmission->getPath(),
            'tls' => $this->securityEnum->value,
        ];
        if ($this->transmission->getHeaderType() == 'http') {
            $returnArray['path'] = '/';
            $returnArray['type'] = 'http';
            $returnArray['host'] = $this->server->address;
        }
        if ($this->transmissionEnum == TransmissionEnum::GRPC) {
            if (!is_null($this->security)) {
                if (!empty($this->security->getAlpn())) {
                    $returnArray['alpn'] = $this->security->getAlpn();
                }
                if (!empty($this->security->getServerName())) {
                    $returnArray['path'] = $this->security->getServerName();
                }
            }
            $returnArray['type'] = (empty($this->transmission->getMultiMode())) ? 'none' : 'multi';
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

    private function encodeLink(array $parameters): string
    {
        return $this->protocol->value . '://' . base64_encode(json_encode($parameters, JSON_UNESCAPED_SLASHES, JSON_PRETTY_PRINT));
    }

    /**
     * @return $this
     *
     * @throws Exception
     */
    public function setAccount(Account $account): static
    {
        $this->account = $account;

        return $this->setInbound($account->inbound);
    }

    /**
     * @return $this
     *
     * @throws Exception
     */
    public function setInbound(ServerInbound $inbound): static
    {
        $this->inbound = $inbound;
        $this->remark = $inbound->remark;
        $this->enable = $inbound->enable;
        $this->listen = $inbound->listen;
        $this->port = $inbound->port;
        $this->protocol = (ProtocolEnum::from($inbound->protocol));
        $this->setStreamSettings($inbound->stream_settings);
        $this->setServer($this->inbound->server);

        return $this;
    }

    /**
     * @return $this
     */
    public function setServer(Server $server): static
    {
        $this->server = $server;

        return $this;
    }
}
