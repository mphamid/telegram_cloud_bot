<?php

namespace App\Http\Controllers;

use App\Events\TelegramUpdateEvent;
use App\Models\Bot;
use Telegram\Bot\Laravel\Facades\Telegram;

class WebhookController extends Controller
{

    public function webhook($botId)
    {
        $bot = Bot::query()->findOrFail($botId);
        TelegramUpdateEvent::dispatch($bot->username, Telegram::bot($bot->username)->getWebhookUpdate());
        return 'ok';
    }
}
