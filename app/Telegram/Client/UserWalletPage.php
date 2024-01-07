<?php

namespace App\Telegram\Client;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Services\Wallet\WalletRepository;
use Morilog\Jalali\Jalalian;

class UserWalletPage extends TelegramPage
{
    public string $callBackKey = 'UW';

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Client, AccessLevelEnum::Reseller];
    }

    protected function replyMessage(): string
    {
        $wallet = resolve(WalletRepository::class)->getUserWallet($this->receiverBot, $this->user);
        $message = '<b>' . __('client_pages.user_wallet.wallet_balance') . "</b> : <code>" . $wallet->balance . "</code>\n";
        $message .= '<b>' . __('client_pages.user_wallet.wallet_block_balance') . "</b> : <code>" . $wallet->blocked_balance . "</code>\n";
//        $message .= '<b>' . __('client_pages.user_wallet.number_of_payment') . "</b> :\n <code>" . Jalalian::fromCarbon($wallet->created_at)->format('Y-m-d H:i:s') . "</code>\n";
        $message .= '<b>' . __('client_pages.user_wallet.last_used') . "</b> :\n <code>" . Jalalian::fromCarbon($wallet->updated_at)->format('Y-m-d H:i:s') . "</code>\n";
//        $message .= '<b>' . __('client_pages.user_wallet.last_charge') . "</b> : <code>" . $wallet->server->show_title . "</code>\n";

        return $message;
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
