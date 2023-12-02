<?php

namespace App\Telegram\Admin\UserManagement;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\BooleanButton;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Bot;
use App\Models\User;
use App\Telegram\Admin\AdminMainMenuPage;
use App\Telegram\Admin\BotManagement\BotConnectionPage;
use App\Telegram\Admin\BotManagement\BotListPage;
use Illuminate\Support\Facades\Cache;

class UserShowPage extends TelegramPage
{
    public string $callBackKey = "US";
    private ?bot $selectedBot;
    private ?string $id;

    public function __construct()
    {
        $this->variableMessage = [
            'n' => __('pages.bot_show.prompt.name'),
            'u' => __('pages.bot_show.prompt.username'),
            't' => __('pages.bot_show.prompt.token'),
        ];
    }

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Admin];
    }

    public function process(User $user, Bot $receiverBot, PageDto $pageDto, string $messageId = null): void
    {
        $this->id = $pageDto->getId();
        $this->user = $user;
        $this->receiverBot = $receiverBot;
        $this->getWebhookUpdate($receiverBot->username);
        $this->reply($messageId);
    }

    /**
     * @inheritDoc
     */
    public function setVariable(User $user, $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        $this->selectedBot = Bot::query()->where('username', $id)->first();
        if (is_null($this->selectedBot)) {
            return false;
        }

        if ($this->selectedBot->id == $receiverBot->id && $variableName != 'n') {
            return $this->SameBotError($receiverBot, $user);
        }
        $variables = ['n' => 'name', 'u' => 'username', 't' => 'token', 'a' => 'is_active'];
        if (array_key_exists($variableName, $variables)) {
            if ($variableName == 'a') {
                $value = boolval($value);
            }
            if ($variableName == 'u') {
                Cache::delete('bot' . $this->selectedBot->id);
            }
            $this->selectedBot->update([$variables[$variableName] => $value]);
            return true;
        }
        return false;
    }

    protected function replyMessage(): string
    {
        $botId = $this->receiverBot->id;
        $userQuery = User::query()
            ->withCount('accounts', function ($query) use ($botId) {
                $query->where('bot_id', $botId);
            })
            ->with('wallets', function ($query) use ($botId) {
                $query->where('bot_id', $botId);
            })
            ->where('id', $this->id)->first();
        $this->selectedBot = Bot::query()->with('servers')->withCount('users')->where('username',)->first();
        return $this->userDetail($userQuery);
    }

    /**
     * @param User|null $userQuery
     * @return string
     */
    public function userDetail(?User $userQuery): string
    {
        if (is_null($userQuery)) {
            return __('pages.user_management.user_not_found');
        }
        $message = '';
        return $message;
    }

    protected function keyboard()
    {
        $actionButtons = [];
        if (!is_null($this->selectedBot)) {
            $botShowPage = (new PageDto())->setPage(self::class)->setId($this->id);
            $promptButton = (new PromptButton())->setPage($botShowPage);
            $booleanButton = (new BooleanButton())->setPage($botShowPage);
            $botConnectionPage = (new PageDto())->setPage(BotConnectionPage::class)->setId($this->id);

            $actionButtons = [
                array_merge(
                    $promptButton->setTitle(__('pages.edit') . __('pages.bot_show.username'))->setVariableName('u')->render(),
                    $promptButton->setTitle(__('pages.edit') . __('pages.bot_show.name'))->setVariableName('n')->render()
                ),
                array_merge(
                    $booleanButton->setTitle(__('pages.edit') . __('pages.bot_show.status'))->setVariableName('a')
                        ->forceHideValue()->setVariableValue($this->selectedBot->is_active)->render(),
                    $promptButton->setTitle(__('pages.edit') . __('pages.bot_show.token'))->setVariableName('t')->render()
                ),
            ];
            $actionButtons[] = [(new ChangePageButton())->setTitle(__('pages.bot_show.manage_connection'))->setPage($botConnectionPage)->render()];
        }
        return $this->appendNavigationButtons($actionButtons);
    }

    /**
     * @param array $actionButtons
     * @return bool|string
     */
    public function appendNavigationButtons(array $actionButtons): string|bool
    {
        $botListPage = (new PageDto())->setPage(BotListPage::class);
        $adminMainPage = (new PageDto())->setPage(AdminMainMenuPage::class);

        $navigationButton = [
            [
                (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($adminMainPage)->render(),
                (new ChangePageButton())->setTitle(__('pages.bot_show.back_to_bot_list'))->setPage($botListPage)->render(),
            ],
        ];
        return $this->inlineKeyboard(array_merge($actionButtons, $navigationButton));
    }
}
