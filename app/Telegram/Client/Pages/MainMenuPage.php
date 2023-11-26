<?php

namespace App\Telegram\Client\Pages;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Telegram\Client\Pages\Buy\SelectServerPage;

class MainMenuPage extends TelegramPage
{
    public string $callBackKey = "MM";

    protected function replyMessage(): string
    {
        return 'به ربات تست خوش آمدید';
    }

    protected function keyboard()
    {
        return $this->inlineKeyboard([
            [(new ChangePageButton())->setTitle(__('pages.select_server'))
                ->setPage((new PageDto())->setPage(SelectServerPage::class))->render()]
        ]);
    }
}
