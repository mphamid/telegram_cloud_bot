<?php

namespace App\Telegram\Admin\BotManagement;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\Models\Bot;
use App\Models\User;
use App\Telegram\Admin\AdminMainMenuPage;
use Exception;
use Illuminate\Support\Facades\Validator;

class BotListPage extends TelegramPage
{
    public string $callBackKey = "BL";

    public function __construct()
    {
        $this->variableMessage['add_new_bot'] = __('pages.bot_list.please_enter_bot_username');
    }

    protected function replyMessage(): string
    {
        return __('pages.bot_list.main');
    }

    protected function keyboard()
    {
        $allBots = Bot::query()->get();
        $numberOfBotInRow = 2;
        $arrayIndex = 0;
        $botButton = [];
        /** @var Bot $bot */
        foreach ($allBots as $index => $bot) {
            $botButton[$arrayIndex][] = (new ChangePageButton())->setTitle($bot->name . " " . $bot->username)->setPage((new PageDto())->setPage(BotShowPage::class)->setId($bot->username))->render();
            if (fmod($index, $numberOfBotInRow) == 0) {
                $arrayIndex++;
            }
        }
        $adminMainPage = (new PageDto())->setPage(AdminMainMenuPage::class);

        $botButton[++$arrayIndex] = (new PromptButton())->setPage((new PageDto())->setPage(BotListPage::class))->setTitle(__('pages.bot_list.add_new_bot'))->setVariableName('add_new_bot')->render();;
        $botButton[++$arrayIndex] = [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($adminMainPage)->render()];


        return $this->inlineKeyboard(array_values($botButton));
    }

    /**
     * @inheritDoc
     */
    public function setVariable(User $user, $connectedBot, ?string $id, string $variableName, ?string $value): bool
    {
        return match ($variableName) {
            'add_new_bot' => $this->addNewBot($value),
            default => false
        };
    }

    /**
     * @throws Exception
     */
    public function addNewBot(?string $value): bool
    {
        $validator = Validator::make(['bot_username' => $value], [
            'bot_username' => "regex:/[\w]*bot/i"
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        return (bool)Bot::query()->create(['name' => '', 'username' => $value, 'token' => '', 'is_active' => false]);
    }
}
