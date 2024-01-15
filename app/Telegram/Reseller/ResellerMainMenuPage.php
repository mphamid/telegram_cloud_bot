<?php

namespace App\Telegram\Reseller;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Enums\ServerStatusEnum;
use App\Enums\Telegram\AccessLevelEnum;
use App\Telegram\Admin\BotManagement\BotCreditListPage;
use App\Telegram\Admin\BotManagement\BotShowPage;
use App\Telegram\Admin\ServerManagement\ServerListPage;
use App\Telegram\Admin\UserManagement\UserManagementPage;

class ResellerMainMenuPage extends TelegramPage
{
    public string $callBackKey = 'RMM';

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Reseller];
    }

    protected function replyMessage(): string
    {
        $creditCurrency = __('currency.' . strtoupper(config('telegram.bot_credit_currency')));
        $serverCount = $this->receiverBot->servers()->where('status', ServerStatusEnum::Active)->count();
        $userCount = $this->receiverBot->users()->count();
        $accountCount = $this->receiverBot->account()->count();
        $message = __('pages.reseller_main.welcome') . "\n" . __('pages.reseller_main.summery_report') . "\n";
        $message .= '<b>' . __('pages.reseller_main.connected_users') . '</b> : <code>' . $userCount . "</code>\n";
        $message .= '<b>' . __('pages.reseller_main.credit_amount') . '</b> : <code>' . number_format($this->receiverBot->credit) . ' ' . $creditCurrency . "</code>\n";
        $message .= '<b>' . __('pages.reseller_main.active_server_count') . '</b> : <code>' . $serverCount . "</code>\n";
        $message .= '<b>' . __('pages.reseller_main.account_count') . '</b> : <code>' . $accountCount . "</code>\n";
        $message .= '<b>' . __('pages.bot_show.server_selection_type') . '</b> : <code>' . $this->receiverBot->server_selection->title() . "</code>\n";
        $sumOfUserBalance = $this->receiverBot->userWallets()->sum('balance');
        $message .= '<b>' . __('pages.bot_show.sum_of_user_balance') . '</b> : <code>' . number_format($sumOfUserBalance) . ' ' . $creditCurrency . "</code>\n";
        $sumOfUserBlockBalance = $this->receiverBot->userWallets()->sum('blocked_balance');
        $message .= '<b>' . __('pages.bot_show.sum_of_user_block_balance') . '</b> : <code>' . number_format($sumOfUserBlockBalance) . ' ' . $creditCurrency . "</code>\n";
        return $message;
    }

    protected function keyboard()
    {
        $buttonArray[] = [(new ChangePageButton())->setTitle(__('pages.user_management.button'))
            ->setPage((new PageDto())->setPage(UserManagementPage::class))->render()];

        $buttonArray[] = [(new ChangePageButton())->setTitle(__('pages.admin_main_page.server_list'))
            ->setPage((new PageDto())->setPage(ServerListPage::class))->render()];

        $botCreditPage = (new PageDto())->setPage(BotCreditListPage::class)->setId($this->receiverBot->username);
        $buttonArray[] = [(new ChangePageButton())->setTitle(__('pages.bot_show.manage_credit'))
            ->setPage($botCreditPage)->render()];

        $botShowPage = (new PageDto())->setPage(BotShowPage::class)->setId($this->receiverBot->username);
        $buttonArray[] = [(new ChangePageButton())->setTitle(__('pages.reseller_main.bot_setting'))
            ->setPage($botShowPage)->render()];

        return $this->inlineKeyboard($buttonArray);
    }
}
