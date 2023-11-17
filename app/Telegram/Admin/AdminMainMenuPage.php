<?php

namespace App\Telegram\Admin;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\Telegram\Admin\BotManagement\BotListPage;
use App\Telegram\Client\Pages\Buy\SelectServerPage;

class AdminMainMenuPage extends TelegramPage
{
    public string $callBackKey = "AdminMainMenu";

    protected function replyMessage(): string
    {
        return 'به مدیریت ربات وی پی ان خوش آمدید';
    }

    protected function keyboard()
    {
        return $this->inlineKeyboard([
            [TelegramPageManager::makeKey('لیست ربات ها', BotListPage::class)]
        ]);
    }
}
