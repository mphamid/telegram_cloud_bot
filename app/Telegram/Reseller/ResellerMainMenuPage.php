<?php

namespace App\Telegram\Reseller;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Telegram\Client\Buy\SelectServerPage;
use App\Telegram\Client\UserWalletPage;

class ResellerMainMenuPage extends TelegramPage
{
    public string $callBackKey = "RMM";

    protected function replyMessage(): string
    {
        return 'شما به عنوان مدیر به این ربات پیام ارسال کرده اید';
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
