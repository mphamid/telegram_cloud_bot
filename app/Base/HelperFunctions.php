<?php

use App\Jobs\TelegramDeleteMessageJob;
use App\Models\Bot;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Telegram\Bot\Laravel\Facades\Telegram;

function loadBotConfiguration(): void
{
    if (!Schema::hasTable('bots')) {
        return;
    }
    $allBots = Bot::query()->where('token', '<>', '')->get();
    $botArray = [];
    foreach ($allBots as $bot) {
        $botArray[$bot->username] = [
            'token' => $bot->token,
        ];
    }
    \Illuminate\Support\Facades\Log::info('register Bot Configurations '.implode(' , ', array_keys($botArray)));
    Config::set('telegram.bots', $botArray);
}

function formatBytes($bytes, $precision = 2): string
{
    $kilobyte = 1024;
    $megabyte = $kilobyte * 1024;
    $gigabyte = $megabyte * 1024;

    if ($bytes < $kilobyte) {
        return $bytes.' B';
    } elseif ($bytes < $megabyte) {
        return round($bytes / $kilobyte, $precision).' KB';
    } elseif ($bytes < $gigabyte) {
        return round($bytes / $megabyte, $precision).' MB';
    } else {
        return round($bytes / $gigabyte, $precision).' GB';
    }
}

function alert(string $botUsername, int $accountId, string $message, $timeout = 15): void
{
    $message = Telegram::bot($botUsername)->sendMessage([
        'chat_id' => $accountId,
        'parse_mode' => 'HTML',
        'text' => $message,
    ]);
    dispatch(new TelegramDeleteMessageJob(
        $botUsername,
        $accountId,
        $message->get('message_id')
    ))->delay(now()->addSeconds($timeout))->onQueue('telegram');
}
