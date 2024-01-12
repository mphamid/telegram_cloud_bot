<?php

namespace App\Telegram\Client\Wallet;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Enums\TransactionTypeEnum;
use App\Services\Wallet\WalletRepository;
use App\Telegram\Client\ClientMainMenuPage;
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
        $latestCharge = $wallet->transactions()->where('type', TransactionTypeEnum::chargeWallet)->latest()->first();
        $latestUsed = $wallet->transactions()->where('type', '!=', TransactionTypeEnum::chargeWallet)->latest()->first();
        $numberOfPayment = $wallet->transactions()->where('type', '!=', TransactionTypeEnum::chargeWallet)->count();
        $message = '<b>' . __('client_pages.user_wallet.wallet_balance') . "</b> : <code>" . number_format($wallet->balance) . "</code>\n";
        $message .= '<b>' . __('client_pages.user_wallet.wallet_block_balance') . "</b> : <code>" . number_format($wallet->blocked_balance) . "</code>\n";
        $message .= '<b>' . __('client_pages.user_wallet.number_of_payment') . "</b> :\n <code>" . $numberOfPayment . "</code>\n";
        $message .= '<b>' . __('client_pages.user_wallet.last_used') . "</b> :\n <code>" . (is_null($latestUsed) ? 'بدون استفاده' : Jalalian::fromCarbon($latestUsed->created_at)->format('Y-m-d H:i:s')) . "</code>\n";
        $message .= '<b>' . __('client_pages.user_wallet.last_charge') . "</b> :\n <code>" . (is_null($latestCharge) ? 'بدون استفاده' : Jalalian::fromCarbon($latestCharge->created_at)->format('Y-m-d H:i:s')) . "</code>\n";

        return $message;
    }

    public function getActionMethodName(string $getActionName): string
    {
        return match ($getActionName) {
            'cw' => 'chargeWallet'
        };
    }

    protected function keyboard()
    {
        $changePageButton = (new ChangePageButton());
        $page = (new PageDto())->setPage(SelectPaymentMethodPage::class);
        $botButton[] = [$changePageButton->setTitle(__('client_pages.user_wallet.charge_wallet'))->setPage($page)->render()];

        $page = (new PageDto())->setPage(WalletTransactionListPage::class);
        $botButton[] = [$changePageButton->setTitle(__('client_pages.user_wallet.wallet_transactions'))->setPage($page)->render()];

        $page = (new PageDto())->setPage(ClientMainMenuPage::class);
        $botButton[] = [$changePageButton->setTitle(__('pages.back_to_main_menu'))->setPage($page)->render()];

        return $this->inlineKeyboard(array_values($botButton));
    }
}
