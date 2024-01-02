<?php

namespace App\Http\Controllers;

use App\Events\TelegramUpdateEvent;
use App\Models\Account;
use App\Models\Bot;
use App\Models\Server;
use App\Services\Inbound\InboundService;
use App\Services\Server\SupportedPanel\Sanaei;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\Objects\Update as UpdateObject;

class WebhookController extends Controller
{
    public function webhook(Request $request, $botId)
    {
        $botUsername = Cache::rememberForever('bot' . $botId, function () use ($botId) {
            $botRow = Bot::query()->find($botId);

            return is_null($botRow) ? null : $botRow->username;
        });
        if (is_null($botUsername)) {
            Log::debug('Bot not found ' . $botId);

            return 'access denied';
        }
        $webhookUpdate = new UpdateObject($request->json());
        TelegramUpdateEvent::dispatch($botUsername, $webhookUpdate);

        return 'ok';
    }

    public function test()
    {
        /*$serverDto = (new ServerInfoDto())
            ->setId('01hjy6q4cpqbjxp3a86cmzzrpt')
            ->setBaseUrl('http://testicloud.goatfromir.xyz:8880')
            ->setUsername('hamid')
            ->setPassword('!77Dm6852Gn#61Syv8\Z1bj4vc{{6WpM')
            ->setInboundId(3)
            ->setAccountBandwidth(1024);
        $inboundData = (new Sanaei())
            ->setServer($serverDto)
            ->getInboundData('8');
        dd($inboundData);*/
        /*for ($i=3;$i<=5;$i++){
            $inbound = ServerInbound::where('inbound_id', $i)->first();
            $inboundService = (new InboundService())->setInbound($inbound);
            $inboundService->getLink();
        }*/
        /*$server = Server::find('01hjy6q4cpqbjxp3a86cmzzrpt');
        $sanaei = (new Sanaei())->setServer($server);
        $account = $sanaei->create('01hjy6q4cct8zswe3bsbwakzk0', '01hjy6q4ce3fmbjx29s7t65jhx');
        dd($account->toArray());*/
        /*$account = Account::find('01hk6317wvpwtk5yw11c362trh');
        $inboundService = (new InboundService())->setAccount($account);
        $inboundService->getLink();*/
    }
}
