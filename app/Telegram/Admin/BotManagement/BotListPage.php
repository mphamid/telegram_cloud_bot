<?php

namespace App\Telegram\Admin\BotManagement;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\Models\Bot;
use App\Models\User;
use App\Telegram\Admin\AdminMainMenuPage;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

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

    /**
     * @param User $user
     * @param $connectedBot
     * @param string $variableName
     * @param string|null $value
     * @return bool
     * @throws Exception
     */
    public function setVariable(User $user, $connectedBot, string $variableName, ?string $value): bool
    {
        return match ($variableName) {
            'add_new_bot' => $this->addNewBot($value)
        };
        Cache::put($variableName, $value);
        Log::debug('set variable ' . $variableName . ' = ' . $value . ' in page admin main menu');
        return true;
    }

    /**
     * @throws Exception
     */
    public function addNewBot(?string $value): bool
    {
        $validator = Validator::make(['bot_username' => $value], [
            'bot_username' => "regex:/[\w]*bot/i"
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        return (bool)Bot::query()->create(['name' => '', 'username' => $value, 'token' => '', 'is_active' => false]);
    }
}
