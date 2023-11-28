<?php

namespace App\Telegram\Admin\BotManagement;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ActionButton;
use App\DTO\Telegram\Buttons\BooleanButton;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\Jobs\TelegramDeleteMessageJob;
use App\Models\Bot;
use App\Models\User;
use App\Telegram\Admin\AdminMainMenuPage;
use Exception;
use Illuminate\Support\Facades\Cache;
use Telegram\Bot\Exceptions\TelegramSDKException;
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
            't' => __('pages.bot_show.prompt.token'),
        ];
    }

    public function process(User $user, $connectedBot, ?string $id, string $messageId = null): void
    {
        $this->id = $id;
        $this->connectedBot = $connectedBot;
        $this->getWebhookUpdate($connectedBot->username);
        $this->reply($messageId);
    }

    /**
     * @param $connectedBot
     * @param User $user
     * @return false
     * @throws TelegramSDKException
     */
    public function SameBotError($connectedBot, User $user): bool
    {
        $message = Telegram::bot($connectedBot->username)->sendMessage([
            'chat_id' => $user->account_id,
            'text' => __('pages.bot_show.can_not_edit_current_bot')
        ]);
        dispatch(new TelegramDeleteMessageJob($connectedBot->username, $user->account_id, $message->get('message_id')))
            ->delay(now()->addSeconds(10))->onQueue('telegram');
        return false;
    }

    /**
     * @param Bot|null $selectedBot
     * @return string
     */
    public function botDetail(?Bot $selectedBot): string
    {
        if (is_null($selectedBot)) {
            return __('pages.bot_show.bot_notfound');
        } else {
            $connectedServer = $selectedBot->servers->pluck('name')->toArray();
            $connectedAdmin = $selectedBot->admins->pluck('username')->toArray();
            return
                '<b>'.__('pages.bot_show.name') . '</b> : ' . (empty($selectedBot->name) ? '⛔️' : $selectedBot->name) . "\n" .
                '<b>'.__('pages.bot_show.username') . '</b> : @' . $selectedBot->username . "\n" .
                '<b>'.__('pages.bot_show.token') . '</b> : ' . (empty($selectedBot->token) ? '⛔️' : $selectedBot->token) . "\n" .
                '<b>'.__('pages.bot_show.status') . '</b> : ' . ($selectedBot->is_active ? __('telegram.active') : __('telegram.inactive')) . "\n" .
                '<b>'.__('pages.bot_show.number_of_user') . '</b> : ' . $selectedBot->users_count . "\n" .
                '<b>'.__('pages.bot_show.admin_list') . '</b> : ' . (empty($connectedAdmin) ? '⛔️' : '@' . implode("\n@", $connectedAdmin)) . "\n" .
                '<b>'.__('pages.bot_show.connected_server') . "</b>\n" . implode("\n", $connectedServer);
        }
    }

    protected function replyMessage(): string
    {
        $this->selectedBot = Bot::query()->with('servers')->withCount('users')->where('username', $this->id)->first();
        return $this->botDetail($this->selectedBot);
    }

    protected function keyboard()
    {
        $actionButtons = [];
        if (!is_null($this->selectedBot)) {
            $botShowPage = (new PageDto())->setPage(self::class)->setId($this->id);
            $promptButton = (new PromptButton())->setPage($botShowPage);
            $booleanButton = (new BooleanButton())->setPage($botShowPage);
            $actionButton = (new ActionButton())->setPage($botShowPage);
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
                $actionButton->setTitle(__('pages.bot_show.delete_bot'))->setActionName('d')->render(),
                [(new ChangePageButton())->setTitle(__('pages.bot_show.manage_connection'))->setPage($botConnectionPage)->render()],
            ];
        }
        $botListPage = (new PageDto())->setPage(BotListPage::class);
        $adminMainPage = (new PageDto())->setPage(AdminMainMenuPage::class);

        $navigationButton = [
            [(new ChangePageButton())->setTitle(__('pages.bot_show.back_to_bot_list'))->setPage($botListPage)->render(),
                (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($adminMainPage)->render()],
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
            return $this->SameBotError($connectedBot, $user);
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

    public function getActionMethodName(string $getActionName): string
    {
        return match ($getActionName) {
            'd' => 'deleteBot',
            default => $getActionName
        };
    }

    /**
     * @param User $user
     * @param $connectedBot
     * @param string|null $id
     * @param $callbackQueryId
     * @return true
     */
    public function deleteBot(User $user, $connectedBot, ?string $id, $callbackQueryId): bool
    {
        $selectedBot = Bot::query()->where('username', $id)->withCount('users')->first();
        try {
            if ($selectedBot->users_count > 0) {
                $message = Telegram::bot($connectedBot->username)->sendMessage([
                    'chat_id' => $user->account_id,
                    'parse_mode' => 'HTML',
                    'text' => __('pages.bot_show.delete_limitation', ['user_num' => $selectedBot->users_count])
                ]);
                dispatch(new TelegramDeleteMessageJob($connectedBot->username, $user->account_id, $message->get('message_id')))
                    ->delay(now()->addSeconds(15))->onQueue('telegram');

                return false;
            }
            $selectedBot->delete();
            return true;
        } catch (Exception $exception) {

        }
        return true;
    }


}
