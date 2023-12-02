<?php

namespace App\Telegram\Admin\UserManagement;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\Callback\ChangePageDto;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Bot;
use App\Models\User;
use App\Telegram\Admin\AdminMainMenuPage;
use App\Telegram\Reseller\ResellerMainMenuPage;
use Exception;
use Illuminate\Support\Facades\Validator;

class UserManagementPage extends TelegramPage
{
    public string $callBackKey = "UM";

    public function __construct()
    {
        $this->variableMessage['search'] = __('pages.user_management.search_prompt');
    }

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Admin, AccessLevelEnum::Reseller];
    }

    /**
     * @inheritDoc
     */
    public function setVariable(User $user, Bot $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        $this->user = $user;
        $this->receiverBot = $receiverBot;
        return match ($variableName) {
            'search' => $this->search($value),
            default => false
        };
    }

    /**
     * @param string|null $value
     * @return bool
     * @throws Exception
     */
    public function search(?string $value): bool
    {
        $validator = Validator::make(['user_id' => $value], [
            'user_id' => "string|min:3"
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
        TelegramPageManager::getPageClass((new SearchUserPage())->callBackKey)
            ->process(
                user: $this->user,
                receiverBot: $this->receiverBot,
                pageDto: (new ChangePageDto())->setPage(SearchUserPage::class)->setId($value),
                messageId: $this->receiverBot->pivot->menu_message_id);
        return false;
    }

    protected function replyMessage(): string
    {
        if ($this->receiverBot->username == config('telegram.admin.bot_username')) {
            $countOfUser = User::query()->count();
        } else {
            $countOfUser = $this->receiverBot->users()->count();
        }
        return __('pages.user_management.count_of_connected_user') . ' : ' . $countOfUser . "\n" .
            __('pages.user_management.search_description');
    }

    protected function keyboard()
    {
        $botButton[] = (new PromptButton())->setPage((new PageDto())->setPage(self::class))->setTitle(__('pages.user_management.search'))->setVariableName('search')->render();
        if ($this->user->accessLevel == AccessLevelEnum::Admin) {
            $mainMenu = (new PageDto())->setPage(AdminMainMenuPage::class);
        } else {
            $mainMenu = (new PageDto())->setPage(ResellerMainMenuPage::class);
        }
        $botButton[] = [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainMenu)->render()];

        return $this->inlineKeyboard(array_values($botButton));
    }
}
