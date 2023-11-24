<?php

namespace App\Telegram\Admin;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Models\User;
use App\Telegram\Admin\BotManagement\BotListPage;
use App\Telegram\Admin\ServerManagement\ServerListPage;

class AdminMainMenuPage extends TelegramPage
{
    public string $callBackKey = "AMM";

    protected function replyMessage(): string
    {
        return 'به مدیریت ربات وی پی ان خوش آمدید';
    }

    protected function keyboard()
    {

        return $this->inlineKeyboard([
            [(new ChangePageButton())->setTitle(__('pages.admin_main_page.bot_list'))
                ->setPage((new PageDto())->setPage(BotListPage::class))->render()],
            [(new ChangePageButton())->setTitle(__('pages.admin_main_page.server_list'))
                ->setPage((new PageDto())->setPage(ServerListPage::class))->render()]

        ]);
    }

    public function setVariable(User $user, $connectedBot, ?string $id, string $variableName, ?string $value): bool
    {
        return true;
    }
}
