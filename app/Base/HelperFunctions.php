<?php

use App\Models\Bot;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;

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
    \Illuminate\Support\Facades\Log::info('register Bot Configurations ' . implode(' , ', array_keys($botArray)));
    Config::set('telegram.bots', $botArray);
}

function humanReadableBandwidth($bandwidth, $unit = "MB")
{
    if ($unit == 'MB') {
        return ($bandwidth < 1024)
            ? $bandwidth . ' MB'
            : ($bandwidth / 1024) . ' GB';
    }
}
