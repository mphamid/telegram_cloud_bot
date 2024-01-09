<?php

namespace App\Http\Controllers;

use App\Events\TelegramUpdateEvent;
use App\Models\Bot;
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

}
