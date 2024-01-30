<?php

namespace App\Telegram;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Enums\ServerStatusEnum;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Bot;
use App\Models\Server;
use App\Models\SpentBotCredit;
use App\Models\User;
use App\Telegram\BatchMessage\BatchSelectTypePage;
use App\Telegram\BotManagement\BotListPage;
use App\Telegram\ServerManagement\ServerListPage;
use App\Telegram\UserManagement\UserManagementPage;

class AdminMainMenuPage extends TelegramPage
{
    public string $callBackKey = 'AMM';

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Admin];
    }

    public function setVariable(User $user, $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        return true;
    }

    protected function replyMessage(): string
    {
        $creditCurrency = __('currency.' . strtoupper(config('telegram.bot_credit_currency')));
        $botCount = Bot::where('is_active', true)->count();
        $serverCount = Server::where('status', ServerStatusEnum::Active)->count();
        $userCount = User::query()->count();
        $totalCredit = Bot::query()->sum('credit');
        $totalProfit = SpentBotCredit::where('withdraw_by_admin', false)->sum('profit');
        $message = __('pages.admin_main_page.welcome') . "\n";
        $message .= '<b>' . __('pages.admin_main_page.bot_count') . '</b> : <code>' . $botCount . "</code>\n";
        $message .= '<b>' . __('pages.admin_main_page.server_count') . '</b> : <code>' . $serverCount . "</code>\n";
        $message .= '<b>' . __('pages.admin_main_page.user_count') . '</b> : <code>' . $userCount . "</code>\n";
        $message .= '<b>' . __('pages.admin_main_page.total_credit') . '</b> : <code>' . number_format($totalCredit) . ' ' . $creditCurrency . "</code>\n";
        $message .= '<b>' . __('pages.admin_main_page.suspend_profit') . '</b> : <code>' . number_format($totalProfit) . ' ' . $creditCurrency . "</code>";

        return $message;
    }

    protected function keyboard()
    {
        return $this->inlineKeyboard([
            [(new ChangePageButton())->setTitle(__('pages.admin_main_page.bot_list'))
                ->setPage((new PageDto())->setPage(BotListPage::class))->render()],
            [(new ChangePageButton())->setTitle(__('pages.admin_main_page.server_list'))
                ->setPage((new PageDto())->setPage(ServerListPage::class))->render()],
            [(new ChangePageButton())->setTitle(__('pages.user_management.button'))
                ->setPage((new PageDto())->setPage(UserManagementPage::class))->render()],
            [(new ChangePageButton())->setTitle(__('pages.batch_message.button'))
                ->setPage((new PageDto())->setPage(BatchSelectTypePage::class))->render()],
            /*[(new ChangePageButton())->setTitle(__('pages.report.button'))
                ->setPage((new PageDto())->setPage(ReportListPage::class))->render()],*/
        ]);
    }
}
