<?php

namespace App\Telegram\Client;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;

class UserWalletPage extends TelegramPage
{
    public string $callBackKey = 'UW';

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Client, AccessLevelEnum::Reseller];
    }

    protected function replyMessage(): string
    {
        return __('client_pages.user_wallet.wallet_amount') . ': 2500000';
    }

    protected function keyboard()
    {

        $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);
        $botButton[] = [(new ChangePageButton())->setTitle(__('client_pages.user_wallet.charge_wallet'))->setPage($mainPage)->render()];

        $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);
        $botButton[] = [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render()];

        return $this->inlineKeyboard(array_values($botButton));
    }
}
