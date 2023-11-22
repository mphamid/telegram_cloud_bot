<?php

namespace App\Telegram\Client\Pages\Buy;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\Telegram\Client\Pages\MainMenuPage;

class SelectServerPage extends TelegramPage
{
    public string $callBackKey = 'SelectServer';

    protected function replyMessage(): string
    {
        return 'سرور خود رو انتخاب کنید';
    }

    protected function keyboard()
    {
        return $this->inlineKeyboard([
            [TelegramPageManager::makeChangePageKey('منوی اصلی', MainMenuPage::class)]
        ]);

    }

}
