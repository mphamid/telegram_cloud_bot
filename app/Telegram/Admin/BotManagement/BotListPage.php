<?php

namespace App\Telegram\Admin\BotManagement;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\Models\Bot;
use App\Telegram\Admin\AdminMainMenuPage;

class BotListPage extends TelegramPage
{
    public string $callBackKey = "BotList";

    protected function replyMessage(): string
    {
        return "لیست ربات های ثبت شده\nلطفا جهت اعمال تغییرات یکی از ربات ها را انتخاب کنید";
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
        $botButton[++$arrayIndex][] = TelegramPageManager::makePageKey('بازگشت به منوی اصلی', AdminMainMenuPage::class);
        return $this->inlineKeyboard(array_values($botButton));
    }
}
