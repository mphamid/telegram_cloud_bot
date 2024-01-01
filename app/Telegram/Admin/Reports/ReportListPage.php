<?php

namespace App\Telegram\Admin\Reports;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Telegram\Admin\AdminMainMenuPage;
use App\Telegram\Admin\UserManagement\UserManagementPage;

class ReportListPage extends TelegramPage
{
    public string $callBackKey = 'RL';

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Admin];
    }

    protected function replyMessage(): string
    {
        return __('pages.report.please_select_report');
    }

    protected function keyboard()
    {
        return $this->inlineKeyboard([
            [(new ChangePageButton())->setTitle(__('pages.report.profit'))
                ->setPage((new PageDto())->setPage(UserManagementPage::class))->render()],
            [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))
                ->setPage((new PageDto())->setPage(AdminMainMenuPage::class))->render()],
        ]);
    }
}
