<?php

namespace App\Telegram\Admin\BotManagement;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\BooleanButton;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\Jobs\TelegramDeleteMessageJob;
use App\Models\Bot;
use App\Models\User;
use App\Telegram\Admin\AdminMainMenuPage;
use Telegram\Bot\Laravel\Facades\Telegram;

class BotShowPage extends TelegramPage
{
    public string $callBackKey = "BS";
    private ?bot $selectedBot;
    private ?string $id;

    public function __construct()
    {
        $this->variableMessage = [
            'n' => __('pages.bot_show.prompt.name'),
            'u' => __('pages.bot_show.prompt.username'),
            't' => __('pages.bot_show.prompt.token')
        ];
    }

    public function process(User $user, $connectedBot, ?string $id, string $messageId = null): void
    {
        $this->id = $id;
        $this->connectedBot = $connectedBot;
        $this->getWebhookUpdate($connectedBot->username);
        $this->reply($messageId);
    }

    protected function replyMessage(): string
    {
        $this->selectedBot = Bot::query()->where('username', $this->id)->first();
        return is_null($this->selectedBot)
            ? __('pages.bot_show.bot_notfound')
            : __('pages.bot_show.main', ['botUsername' => $this->selectedBot->username]);
    }

    protected function keyboard()
    {
        $actionButtons = [];
        if (!is_null($this->selectedBot)) {
            $botShowPage = (new PageDto())->setPage(self::class)->setId($this->id);
            $promptButton = (new PromptButton())->setPage($botShowPage)->forceShowValue();
            $booleanButton = (new BooleanButton())->setPage($botShowPage);
            $actionButtons = [
                $promptButton->setTitle(__('pages.name'))->setVariableName('n')->setVariableValue($this->selectedBot->name)->render(),
                $promptButton->setTitle(__('pages.username'))->setVariableName('u')->setVariableValue($this->selectedBot->username)->render(),
                $promptButton->setTitle(__('pages.token'))->setVariableName('t')->setVariableValue($this->selectedBot->token)->render(),
                $booleanButton->setTitle(__('pages.status'))->setVariableName('a')->setVariableValue($this->selectedBot->is_active)->render(),
            ];
        }
        $botListPage = (new PageDto())->setPage(BotListPage::class);
        $adminMainPage = (new PageDto())->setPage(AdminMainMenuPage::class);

        $navigationButton = [
            [(new ChangePageButton())->setTitle(__('pages.bot_show.back_to_bot_list'))->setPage($botListPage)->render()],
            [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($adminMainPage)->render()],
        ];
        return $this->inlineKeyboard(array_merge($actionButtons, $navigationButton));
    }

    /**
     * @inheritDoc
     */
    public function setVariable(User $user, $connectedBot, ?string $id, string $variableName, ?string $value): bool
    {
        $this->selectedBot = Bot::query()->where('username', $id)->first();
        if (is_null($this->selectedBot)) {
            return false;
        }

        if ($this->selectedBot->id == $connectedBot->id && $variableName != 'n') {
            $message = Telegram::bot($connectedBot->username)->sendMessage([
                'chat_id' => $user->account_id,
                'text' => __('pages.bot_show.can_not_edit_current_bot')
            ]);
            dispatch(new TelegramDeleteMessageJob($connectedBot->username, $user->account_id, $message->get('message_id')))
                ->delay(now()->addSeconds(10))->onQueue('telegram');
            return false;
        }
        $variables = ['n' => 'name', 'u' => 'username', 't' => 'token', 'a' => 'is_active'];
        if (array_key_exists($variableName, $variables)) {
            if ($variableName == 'a') {
                $value = boolval($value);
            }
            $this->selectedBot->update([$variables[$variableName] => $value]);
            return true;
        }
        return false;
    }
}
