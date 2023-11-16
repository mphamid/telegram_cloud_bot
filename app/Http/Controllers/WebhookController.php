<?php

namespace App\Http\Controllers;

use Telegram\Bot\Laravel\Facades\Telegram;

class WebhookController extends Controller
{
    public function telegramCall()
    {
        return Telegram::bot('mybot')->getMe();
    }
}
