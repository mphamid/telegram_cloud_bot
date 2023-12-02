<?php

namespace App\Telegram\Reseller;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Telegram\Admin\ServerManagement\ServerListPage;
use App\Telegram\Client\Buy\SelectServerPage;
use App\Telegram\Client\UserWalletPage;

class ResellerMainMenuPage extends TelegramPage
{
    public string $callBackKey = "RMM";

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Reseller];
    }

    protected function replyMessage(): string
    {
        return 'شما به عنوان مدیر به این ربات پیام ارسال کرده اید';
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
        $buttonArray[] = [(new ChangePageButton())->setTitle(__('pages.admin_main_page.server_list'))
            ->setPage((new PageDto())->setPage(ServerListPage::class))->render()];
        return $this->inlineKeyboard($buttonArray);
    }
}
