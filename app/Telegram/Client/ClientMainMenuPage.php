<?php

namespace App\Telegram\Client;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Enums\OrderStatusEnum;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Order;
use App\Telegram\Client\Buy\ConfirmBuyAccountPage;
use App\Telegram\Client\Buy\SelectServerPage;
use Illuminate\Support\Facades\Log;

class ClientMainMenuPage extends TelegramPage
{
    public string $callBackKey = "CMM";

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Client, AccessLevelEnum::Reseller];
    }

    protected function replyMessage(): string
    {
        return $this->receiverBot->welcome_message;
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
        $configNumber = $this->receiverBot->serverConfig()->count();
        $buttonArray[] =
            [(new ChangePageButton())->setTitle(__('client_pages.manage_wallet'))->setPage($manageWalletPage)->render()];
        $buttonArray[] =
            [(new ChangePageButton())->setTitle(__('client_pages.buy_account'))->setPage($buyNewAccount)->render()];
        if ($configNumber > 0) {
            $buttonArray[] =
                [(new ChangePageButton())->setTitle(__('client_pages.manage_my_account'))->setPage($buyNewAccount)->render()];
        }
        return $this->inlineKeyboard($buttonArray);
    }
}
