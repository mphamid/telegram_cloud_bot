<?php

namespace App\Telegram\Client;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Enums\OrderStatusEnum;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Account;
use App\Models\Order;
use App\Telegram\Client\Account\AccountListPage;
use App\Telegram\Client\Buy\ConfirmBuyAccountPage;
use App\Telegram\Client\Buy\SelectServerPage;
use App\Telegram\Client\Wallet\UserWalletPage;

class ClientMainMenuPage extends TelegramPage
{
    public string $callBackKey = 'CMM';

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Client, AccessLevelEnum::Reseller];
    }

    protected function replyMessage(): string
    {
        return empty($this->receiverBot->welcome_message) ? __('pages.client_main.welcome') : $this->receiverBot->welcome_message;
    }

    protected function keyboard()
    {
        $pendingOrder = Order::query()
            ->where('status', OrderStatusEnum::Pending)
            ->where('user_id', $this->user->id)
            ->where('bot_id', $this->receiverBot->id)->first();
        if (is_null($pendingOrder)) {
            $buyNewAccount = (new PageDto())->setPage(SelectServerPage::class);
        } else {
            $buyNewAccount = (new PageDto())->setPage(ConfirmBuyAccountPage::class)->setId($pendingOrder->id);
        }
        $manageWalletPage = (new PageDto())->setPage(UserWalletPage::class);
        $accountListPage = (new PageDto())->setPage(AccountListPage::class);
        $accountNumber = Account::query()
            ->where('bot_id', $this->receiverBot->id)
            ->where('user_id', $this->user->id)
            ->count();
        $buttonArray[] =
            [(new ChangePageButton())->setTitle(__('client_pages.manage_wallet'))->setPage($manageWalletPage)->render()];
        if ($this->receiverBot->credit > ($this->receiverBot->create_price * ($this->receiverBot->create_fee / 100))) {
            $buttonArray[] =
                [(new ChangePageButton())->setTitle(__('client_pages.buy_account'))->setPage($buyNewAccount)->render()];
        }
        if ($accountNumber > 0) {
            $buttonArray[] =
                [(new ChangePageButton())->setTitle(__('client_pages.manage_my_account'))->setPage($accountListPage)->render()];
        }

        return $this->inlineKeyboard($buttonArray);
    }
}
