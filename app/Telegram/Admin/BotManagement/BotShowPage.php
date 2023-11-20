<?php

namespace App\Telegram\Admin\BotManagement;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\Models\Bot;
use App\Models\User;

class BotShowPage extends TelegramPage
{
    public string $callBackKey = "BotShow";
    private bot $selectedBot;

    public function process(User $user, $connectedBot, array $extraCallParameter, string $messageId = null): void
    {
        $this->connectedBot = $connectedBot;
        $this->getWebhookUpdate($connectedBot->username);
        $this->selectedBot = Bot::query()->where('username', $extraCallParameter[1])->first();
        $this->reply($messageId);
    }

    protected function replyMessage(): string
    {
        return "شما ربات " . $this->selectedBot->name . ' را انتخاب کرده اید';
    }

    protected function keyboard()
    {
        $allBots = Bot::query()->get();
        $numberOfBotInRow = 2;
        $arrayIndex = 0;
        $botButton = [];
        /** @var Bot $bot */
        foreach ($allBots as $index => $bot) {
            $botButton[$arrayIndex][] = TelegramPageManager::makePageKey($bot->name . '(' . $bot->username . ')', BotShowPage::class, [$bot->username]);
            if (fmod($index, $numberOfBotInRow) == 0) {
                $arrayIndex++;
            }
        }
        $botButton[++$arrayIndex][] = TelegramPageManager::makePageKey('بازگشت به لیست بات ها', BotListPage::class);
        return $this->inlineKeyboard(array_values($botButton));
    }
}
