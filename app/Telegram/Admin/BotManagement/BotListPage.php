<?php

namespace App\Telegram\Admin\BotManagement;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\Models\Bot;
use App\Models\User;
use App\Telegram\Admin\AdminMainMenuPage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class BotListPage extends TelegramPage
{
    public string $callBackKey = "BotList";
    protected array $variables = [];

    public function __construct()
    {
        $this->variables['add_new_bot'] = __('pages.bot_list.please_enter_bot_username');
    }

    protected function replyMessage(): string
    {
        return __('pages.bot_list.main');
    }

    protected function keyboard()
    {
        $allBots = Bot::query()->get();
        $numberOfBotInRow = 2;
        $arrayIndex = 0;
        $botButton = [];
        /** @var Bot $bot */
        foreach ($allBots as $index => $bot) {
            $botButton[$arrayIndex][] = TelegramPageManager::makeChangePageKey($bot->name . " ".$bot->username, BotShowPage::class, $bot->username);
            if (fmod($index, $numberOfBotInRow) == 0) {
                $arrayIndex++;
            }
        }
        $botButton[++$arrayIndex] = TelegramPageManager::makePromptKey(__('pages.bot_list.add_new_bot'), BotListPage::class, 'add_new_bot');
        $botButton[++$arrayIndex] = [TelegramPageManager::makeChangePageKey(__('pages.back_to_main_menu'), AdminMainMenuPage::class)];

        return $this->inlineKeyboard(array_values($botButton));
    }

    public function setVariable(User $user, $connectedBot, string $variableName, ?string $value): bool
    {
        if ($variableName == 'add_new_bot') {
            throw new \Exception('مقدار وارد شده('.$value.') مجاز نیست');
            return (bool)Bot::query()->create(['name' => '', 'username' => $value, 'token' => '', 'is_active' => false]);
        }
        Cache::put($variableName, $value);
        Log::debug('set variable ' . $variableName . ' = ' . $value . ' in page admin main menu');
        return true;
    }
}
