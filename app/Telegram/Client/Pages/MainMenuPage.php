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
        $selectServerPage = (new PageDto())->setPage(SelectServerPage::class);
        $manageWalletPage = (new PageDto())->setPage(UserWalletPage::class);
        $configNumber = $this->connectedBot->serverConfig()->count();
        $buttonArray[] =
            [(new ChangePageButton())->setTitle(__('client_pages.manage_wallet'))->setPage($manageWalletPage)->render()];
        $buttonArray[] =
            [(new ChangePageButton())->setTitle(__('client_pages.buy_account'))->setPage($selectServerPage)->render()];
        if ($configNumber > 0) {
            $buttonArray[] =
                [(new ChangePageButton())->setTitle(__('client_pages.manage_my_account'))->setPage($selectServerPage)->render()];
        }
        return $this->inlineKeyboard($buttonArray);
    }
}
