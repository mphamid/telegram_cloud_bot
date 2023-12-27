<?php

namespace App\Http\Controllers;

use App\Events\TelegramUpdateEvent;
use App\Models\Bot;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\Laravel\Facades\Telegram;

class WebhookController extends Controller
{

    public function webhook($botId)
    {
        $botUsername = Cache::rememberForever('bot' . $botId, function () use ($botId) {
            $botRow = Bot::query()->find($botId);
            return is_null($botRow) ? null : $botRow->username;
        });
        if (is_null($botUsername)) {
            Log::debug('Bot not found '.$botId);
            return 'access denied';
        }
        TelegramUpdateEvent::dispatch($botUsername, Telegram::bot($botUsername)->getWebhookUpdate());
        return 'ok';
    }
}
