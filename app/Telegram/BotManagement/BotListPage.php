<?php

namespace App\Telegram\BotManagement;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\Buttons\TitleButton;
use App\DTO\Telegram\Callback\ChangePageDto;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Bot;
use App\Models\User;
use App\Telegram\AdminMainMenuPage;
use Exception;
use Illuminate\Support\Facades\Validator;

class BotListPage extends TelegramPage
{
    public string $callBackKey = 'BL';

    public function __construct()
    {
        $this->variableMessage['add_new_bot'] = __('pages.bot_list.please_enter_bot_username');
    }

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Admin];
    }

    /**
     * @inheritDoc
     */
    public function setVariable(User $user, $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        return match ($variableName) {
            'add_new_bot' => $this->addNewBot($user, $receiverBot, $value),
            default => false
        };
    }

    /**
     * @throws Exception
     */
    public function addNewBot(User $user, $receiverBot, ?string $value): bool
    {
        $validator = Validator::make(['bot_username' => $value], [
            'bot_username' => "regex:/[\w]*bot/i",
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
        if (Bot::query()->where('username', $value)->first()) {
            throw new Exception('Duplicate Username');
        }
        Bot::query()->create(['name' => '', 'username' => $value, 'welcome_message' => '', 'token' => '', 'is_active' => false]);
        TelegramPageManager::getPageClass((new BotShowPage())->callBackKey)
            ->process(
                user: $user,
                receiverBot: $receiverBot,
                pageDto: (new ChangePageDto())->setPage(BotShowPage::class)->setId($value),
                messageId: $receiverBot->pivot->menu_message_id
            );
        return false;
    }

    protected function replyMessage(): string
    {
        return __('pages.bot_list.main');
    }

    protected function keyboard()
    {
        $allBots = Bot::query()->get();
        $arrayIndex = 0;
        $buttonArray[$arrayIndex++] = [
            (new TitleButton())->setTitle(__('pages.bot_show.credit'))->render(),
            (new TitleButton())->setTitle(__('pages.bot_show.username'))->render(),
            (new TitleButton())->setTitle(__('pages.bot_show.status'))->render(),
            (new TitleButton())->setTitle(__('pages.bot_show.name'))->render(),
        ];
        $page = (new PageDto())->setPage(BotShowPage::class);
        /** @var Bot $bot */
        foreach ($allBots as $index => $bot) {
            $page->setId($bot->username);
            $title = (empty($bot->name) ? $bot->username : $bot->name)
                . ($bot->username == config('telegram.admin.bot_username') ? ' ⭐️' : '');
            $bt = (new ChangePageButton())->setPage($page);
            $buttonArray[$arrayIndex++] = [
                $bt->setTitle(number_format($bot->credit))->render(),
                $bt->setTitle($bot->username)->render(),
                $bt->setTitle($bot->is_active ? "✅" : "❌")->render(),
                $bt->setTitle($title)->render(),
            ];
        }
        $adminMainPage = (new PageDto())->setPage(AdminMainMenuPage::class);

        $buttonArray[++$arrayIndex] = (new PromptButton())->setPage((new PageDto())->setPage(BotListPage::class))->setTitle(__('pages.bot_list.add_new_bot'))->setVariableName('add_new_bot')->render();
        $buttonArray[++$arrayIndex] = [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($adminMainPage)->render()];

        return $this->inlineKeyboard(array_values($buttonArray));
    }
}
