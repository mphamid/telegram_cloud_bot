<?php

namespace App\Telegram\Client\Pages;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\Telegram\Client\Pages\Buy\SelectServerPage;

class MainMenuPage extends TelegramPage
{
    public string $callBackKey = "MainMenu";

    protected function replyMessage(): string
    {
        return 'به ربات تست خوش آمدید';
    }

    protected function keyboard()
    {
        return $this->inlineKeyboard([
            [TelegramPageManager::makeChangePageKey('انتخاب سرور', SelectServerPage::class)]
        ]);
    }
}
