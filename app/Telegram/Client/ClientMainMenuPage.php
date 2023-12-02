<?php

namespace App\Telegram\Client;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Telegram\Client\Buy\SelectServerPage;

class ClientMainMenuPage extends TelegramPage
{
    public string $callBackKey = "CMM";

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Client, AccessLevelEnum::Reseller];
    }

    protected function replyMessage(): string
    {
        return 'به ربات تست خوش آمدید';
    }

    protected function keyboard()
    {
        $selectServerPage = (new PageDto())->setPage(SelectServerPage::class);
        $manageWalletPage = (new PageDto())->setPage(UserWalletPage::class);
        $configNumber = $this->receiverBot->serverConfig()->count();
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
