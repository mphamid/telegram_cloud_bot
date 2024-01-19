<?php

use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Jobs\TelegramDeleteMessageJob;
use App\Models\Bot;
use App\Telegram\ClientMainMenuPage;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Telegram\Bot\Laravel\Facades\Telegram;

function maskText(string $text, int $numberOfDisplay = 3): string
{
    return substr($text, 0, $numberOfDisplay) . '***' . substr($text, -1 * $numberOfDisplay);
}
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
    Config::set('telegram.bots', $botArray);
}

function formatBytes($bytes, $precision = 2): string
{
    $kilobyte = 1024;
    $megabyte = $kilobyte * 1024;
    $gigabyte = $megabyte * 1024;

    if ($bytes < $kilobyte) {
        return $bytes . ' B';
    } elseif ($bytes < $megabyte) {
        return round($bytes / $kilobyte, $precision) . ' KB';
    } elseif ($bytes < $gigabyte) {
        return round($bytes / $megabyte, $precision) . ' MB';
    } else {
        return round($bytes / $gigabyte, $precision) . ' GB';
    }
}

function alert(string $botUsername, int $accountId, string $message, $timeout = 15): void
{
    $message = Telegram::bot($botUsername)->sendMessage([
        'chat_id' => $accountId,
        'parse_mode' => 'HTML',
        'text' => $message,
    ]);
    if ($timeout > 0) {
        dispatch(new TelegramDeleteMessageJob(
            $botUsername,
            $accountId,
            $message->get('message_id')
        ))->delay(now()->addSeconds($timeout))->onQueue('telegram');
    }
}

function insufficientAlert(string $botUsername, int $accountId): void
{
    $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);
    $botButton[] = [(new ChangePageButton())->setTitle(__('client_pages.user_wallet.charge_wallet'))->setPage($mainPage)->render()];

    $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);
    $botButton[] = [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render()];

    $message = Telegram::bot($botUsername)->sendMessage([
        'chat_id' => $accountId,
        'parse_mode' => 'HTML',
        'text' => __('telegram.user_insufficient_balance'),
        'reply_markup' => json_encode(['inline_keyboard' => array_values($botButton)])
    ]);
}

function persianToEnglishNumber($string): array|string
{
    $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    $arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

    $num = range(0, 9);
    $convertedPersianNums = str_replace($persian, $num, $string);
    return str_replace($arabic, $num, $convertedPersianNums);
}

function createProgressBar(int $percentage = 0, int $totalCharacters = 20): string
{
    // Validate inputs
    $totalCharacters = max(1, $totalCharacters); // Ensure at least one character
    $percentage = max(0, min(100, $percentage)); // Ensure percentage is between 0 and 100

    // Calculate the number of characters for the progress and remaining
    $progressChars = round($totalCharacters * ($percentage / 100));
    $remainingChars = $totalCharacters - $progressChars;

    // Build the progress bar string
    // Output the progress bar
    return $percentage . '% [' . str_repeat('█', $progressChars) . str_repeat('░', $remainingChars) . ']';
}
