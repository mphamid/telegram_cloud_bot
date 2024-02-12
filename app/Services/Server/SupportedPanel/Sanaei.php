<?php

namespace App\Services\Server\SupportedPanel;

use App\Enums\ServerStatusEnum;
use App\Models\Account;
use App\Models\AccountUsageLog;
use App\Models\Server;
use App\Services\Inbound\InboundService;
use App\Services\Server\PanelAbstract;
use App\Services\Server\ServerException;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use mphamid\ServiceRepository\ServiceException;
use Throwable;

class Sanaei extends PanelAbstract
{
    public function changeStatus(string|Account $account, bool $status = false): bool
    {
        if (is_string($account)) {
            $account = Account::query()->where('id', $account)->first();
        }
        $clientArray = [
            'id' => $account->client_id,
            'flow' => '',
            'email' => $account->key,
            'limitIp' => 0,
            'totalGB' => $this->serverInfo->getAccountBandwidth(),
            'expiryTime' => 0,
            'enable' => $status,
            'tgId' => '',
            'subId' => $this->getNewSubId(),
            'reset' => 0,
        ];
        $requestArray = [
            'id' => $this->serverInfo->getInboundId(),
            'settings' => json_encode(['clients' => [$clientArray]]),
        ];
        $blockAccount = $this->post('/panel/inbound/updateClient/' . $account->client_id, $requestArray);
        if (!is_null($blockAccount) && $blockAccount->json('success')) {
            return true;
        }
        Log::critical('Error in disable account server id :' . $this->serverInfo->getId(), [$requestArray, $blockAccount]);
        return false;
        //        http://143.110.216.68:1443/panel/inbound/updateClient/3f620cf6-0f73-4b17-b7c0-1fef6c6a2b9b
        /*id: 1
        settings: {"clients": [{
          "id": "3f620cf6-0f73-4b17-b7c0-1fef6c6a2b9b",
          "flow": "",
          "email": "grmuh5rz",
          "limitIp": 0,
          "totalGB": 0,
          "expiryTime": 0,
          "enable": false,
          "tgId": "",
          "subId": "r2i4quc04hnbolv4",
          "reset": 0
        }]}*/
    }

    public function delete()
    {
        //        http://143.110.216.68:1443/panel/inbound/2/delClient/19ba76f0-195b-4d61-9619-9250e1a7411b

    }

    public function active()
    {
        //        http://143.110.216.68:1443/panel/inbound/updateClient/3f620cf6-0f73-4b17-b7c0-1fef6c6a2b9b
        /*id: 1
        settings: {"clients": [{
          "id": "3f620cf6-0f73-4b17-b7c0-1fef6c6a2b9b",
          "flow": "",
          "email": "grmuh5rz",
          "limitIp": 0,
          "totalGB": 0,
          "expiryTime": 0,
          "enable": false,
          "tgId": "",
          "subId": "r2i4quc04hnbolv4",
          "reset": 0
        }]}*/
    }

    /**
     * @param string|Account $account
     * @return bool
     */
    public function resetBandwidth(string|Account $account): bool
    {
        if (is_string($account)) {
            $account = Account::query()->where('id', $account)->first();
        }
        $clientTraffic = $this->post('/panel/inbound/' . $account->inbound_id . '/resetClientTraffic/' . $account->key);
        if (!is_null($clientTraffic) && $clientTraffic->json('success')) {
            return true;
        }
        return false;
    }

    /**
     * @param string|Account $account
     * @return AccountUsageLog|null
     */
    public function getBandwidth(string|Account $account): ?AccountUsageLog
    {
        if (is_string($account)) {
            $account = Account::query()->where('id', $account)->first();
        }
        $clientTraffic = $this->get('/panel/api/inbounds/getClientTraffics/' . $account->key);
        if (is_null($clientTraffic) || !$clientTraffic->json('success')) {
            return null;
        }
        $trafficObject = $clientTraffic->json('obj');
        if (is_null($trafficObject)) {
            $account->is_active = false;
            $account->save();
        }
        if (isset($trafficObject['up']) && $trafficObject['up'] == 0) {
            $accountLog = new AccountUsageLog();
            $accountLog->account_id = $account->id;
            $accountLog->upload_bandwidth = 0;
            $accountLog->download_bandwidth = 0;
            $accountLog->checked_timestamp = time();
            return $accountLog;
        }
        $upload = $trafficObject['up'] ?? 0;
        $download = $trafficObject['down'] ?? 0;
        if (empty($upload) && empty($download)) {
            return null;
        }
        $lastUsage = AccountUsageLog::query()->where('account_id', $account->id)->latest('checked_timestamp')->first();
        if (!is_null($lastUsage) && $lastUsage->upload_bandwidth == $upload && $lastUsage->download_bandwidth == $download) {
            return null;
        } else {
            return AccountUsageLog::query()->create([
                'account_id' => $account->id,
                'upload_bandwidth' => $upload,
                'download_bandwidth' => $download,
                'checked_timestamp' => time(),
            ]);
        }
    }

    /**
     * @throws ServerException
     */
    private function getClient(bool $withCookie = true): PendingRequest
    {
        $httpClient = Http::asForm()->baseUrl($this->serverInfo->getBaseUrl());
        if (!$withCookie) {
            return $httpClient;
        }
        $cookieData = $this->getCookies();
        if (empty($cookieData)) {
            throw new ServerException(ServerException::CANT_LOGIN_TO_SERVER);
        }

        return $httpClient->timeout(10)->withCookies(...$cookieData);
    }

    private function getCookies()
    {
        $cacheData = Cache::get($this->getSessionCacheKey());
        if (empty($cacheData)) {
            $this->login();
            $cacheData = Cache::get($this->getSessionCacheKey());
            if (empty($cacheData)) {
                return null;
            }
        }

        return [[$cacheData['Name'] => $cacheData['Value']], $cacheData['Domain']];
    }

    private function getSessionCacheKey(): string
    {
        return 'Server' . $this->serverInfo->getId();
    }

    /**
     * @return bool
     *
     * @throws ServerException
     */
    private function login()
    {
        $formData = [
            'username' => $this->serverInfo->getUsername(),
            'password' => $this->serverInfo->getPassword(),
        ];
        $response = $this->post('/login', $formData, false);
        if (is_null($response)) {
            return false;
        }
        if (!$response->json('success')) {
            $this->changeServerStatus(ServerStatusEnum::WrongData);
            return false;
        }
        $sessionCookie = $response->cookies()->getCookieByName('session');
        $cacheTtl = Carbon::parse($sessionCookie->getExpires())->diffInSeconds(now());
        Cache::remember($this->getSessionCacheKey(), $cacheTtl, function () use ($sessionCookie) {
            return $sessionCookie->toArray();
        });

        return true;
    }

    /**
     * @throws ServerException
     */
    public function create(string $botId, string $userId): Account|false
    {
        $clientId = Str::uuid()->toString();
        $accountKey = $this->getNewKey();
        $clientArray = [
            'id' => $clientId,
            'flow' => '',
            'email' => $accountKey,
            'limitIp' => 0,
            'totalGB' => $this->serverInfo->getAccountBandwidth(),
            'expiryTime' => 0,
            'enable' => true,
            'tgId' => '',
            'subId' => $this->getNewSubId(),
            'reset' => 0,
        ];
        $requestArray = [
            'id' => $this->serverInfo->getInboundId(),
            'settings' => json_encode(['clients' => [$clientArray]]),
        ];
        $response = $this->post('/panel/inbound/addClient', $requestArray);
        if (is_null($response) || !$response->successful()) {
            return false;
        }
        if (!$response->json('success')) {
            return false;
        }
        $inboundData = $this->getInboundData($this->serverInfo->getInboundId());
        $account = Account::create([
            'client_id' => $clientId,
            'title' => $accountKey,
            'key' => $accountKey,
            'inbound_id' => $this->serverInfo->getInboundId(),
            'server_id' => $this->serverInfo->getId(),
            'bot_id' => $botId,
            'user_id' => $userId,
            'link' => '',
            'is_active' => true,
            'payment_cycle' => $this->serverInfo->getPaymentCycle(),
            'paid_bandwidth' => 0,
            'unpaid_bandwidth' => 0,
        ]);
        $link = (new InboundService())->setAccount($account)->getLink();
        $account->link = $link;
        $account->save();
        return $account;
    }

    /**
     * @param int $inboundId
     * @param bool $updateData
     * @return false|Model
     *
     * @throws Exception
     */
    public function getInboundData(int $inboundId, bool $updateData = false): ?Model
    {
        $response = $this->get('/panel/api/inbounds/get/' . $inboundId);
        if (is_null($response) || !$response->successful() || !$response->json('success')) {
            return null;
        }
        $inboundObject = $response->json('obj');
        $server = Server::find($this->serverInfo->getId());
        if (is_null($server)) {
            // TODO : change exception
            throw new Exception('serverNotFound');
        }
        $dataArray = [
            'inbound_id' => $inboundId,
            'remark' => $inboundObject['remark'],
            'enable' => $inboundObject['enable'],
            'listen' => $inboundObject['listen'],
            'port' => $inboundObject['port'],
            'protocol' => $inboundObject['protocol'],
            'stream_settings' => $inboundObject['streamSettings'],
            'sniffing' => $inboundObject['sniffing'],
        ];
        if ($updateData && $inbound = $server->inbounds()->where('inbound_id', $inboundId)->first()) {
            $inbound->update($dataArray);
        }

        return $server->inbounds()->firstOrCreate(['inbound_id' => $inboundId], $dataArray);
    }


    private function post(string $address, array $formData = [], bool $withCookie = true)
    {
        try {
            $result = $this->getClient($withCookie)->post($address, $formData)->throw();
            if (is_null($result)) {
                throw new Exception('null result');
            }
            return $result;
        } catch (ServiceException $exception) {
            return null;
        } catch (Throwable $exception) {
            $this->changeServerStatus(ServerStatusEnum::TimeOut);
            return null;
        }
    }

    private function get(string $address)
    {
        try {
            $result = $this->getClient()->get($address)->throw();
            if (is_null($result)) {
                throw new Exception('null result');
            }
            return $result;
        } catch (ServiceException $exception) {
            return null;
        } catch (Throwable $exception) {
            $this->changeServerStatus(ServerStatusEnum::TimeOut);
            return null;
        }
    }

    private function changeServerStatus(ServerStatusEnum $serverStatus): void
    {
        $server = Server::find($this->serverInfo->getId());
        if (!is_null($server)) {
            $server->update(['status' => $serverStatus->value]);
        }
        if ($serverStatus == ServerStatusEnum::TimeOut) {
            $message = __('telegram.timeout_alert') . "\n";
            $message .= __('telegram.timeout_retry_alert') . "\n";
            $message .= __('telegram.timeout_disable_alert') . "\n";
            $message .= "Name : " . $server->name . "\n";
            $message .= "Address : " . $server->address . "\n";
            $message .= "Domain : " . $server->domain;
            $this->alertToServerOwners($server, $message);
        }
    }
}
