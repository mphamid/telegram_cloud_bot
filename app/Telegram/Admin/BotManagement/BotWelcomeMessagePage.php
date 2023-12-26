<?php

namespace App\Telegram\Admin\BotManagement;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Bot;
use App\Models\User;
use App\Telegram\Admin\AdminMainMenuPage;
use App\Telegram\Reseller\ResellerMainMenuPage;
use Exception;
use Illuminate\Support\Facades\Validator;

class BotWelcomeMessagePage extends TelegramPage
{
    public string $callBackKey = "BWM";

    public function __construct()
    {
        $this->variableMessage['wm'] = __('pages.bot_show.prompt.welcome_message');
    }

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Admin, AccessLevelEnum::Reseller];
    }

    /**
     * @param User $user
     * @param $receiverBot
     * @param string|null $id
     * @param string $variableName
     * @param string|null $value
     * @return bool
     * @throws Exception
     */
    public function setVariable(User $user, $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        $validator = Validator::make(['description' => $value], [
            'description' => "required|string|min:20"
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
        $selectedBot = Bot::query()->with('servers')->where('username', $id)->first();
        return $selectedBot->update(['welcome_message' => $value]);
    }

    protected function replyMessage(): string
    {
        $selectedBot = Bot::query()->with('servers')->where('username', $this->pageDto->getId())->first();
        if (is_null($selectedBot)) {
            return __('pages.record_not_found');
        }
        return empty($selectedBot->welcome_message) ? '---' : $selectedBot->welcome_message;
    }

    protected function keyboard()
    {
        $promptButton = (new PromptButton())->setPage($this->pageDto);
        $buttonArray[] = $promptButton->setTitle(__('pages.edit') . __('pages.bot_show.welcome_message'))->setVariableName('wm')->render();
        $buttonArray[] = $this->navigationButton();

        return $this->inlineKeyboard(array_values($buttonArray));
    }

    private function navigationButton(): array
    {
        return ($this->user->accessLevel == AccessLevelEnum::Admin)
            ? $this->adminNavigationButton()
            : $this->resellerNavigationButton();
    }
    private function adminNavigationButton(): array
    {
        $adminMainPage = (new PageDto())->setPage(AdminMainMenuPage::class);
        $editBotPage = (new PageDto())->setPage(BotShowPage::class)->setId($this->pageDto->getId());
        return [
            (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($adminMainPage)->render(),
            (new ChangePageButton())->setTitle(__('pages.bot_show.back_to_bot_edit'))->setPage($editBotPage)->render(),
        ];
    }
    private function resellerNavigationButton(): array
    {
        $adminMainPage = (new PageDto())->setPage(ResellerMainMenuPage::class);
        $editBotPage = (new PageDto())->setPage(BotShowPage::class)->setId($this->pageDto->getId());
        return [
            (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($adminMainPage)->render(),
            (new ChangePageButton())->setTitle(__('pages.reseller_main.bot_setting'))->setPage($editBotPage)->render(),
        ];
    }
}
