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
            'c' => __('pages.bot_show.prompt.connect_to_admin')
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

    protected function replyMessage(): string
    {
        $this->selectedBot = Bot::query()->with('servers')->withCount('users')->where('username', $this->id)->first();
        if (is_null($this->selectedBot)) {
            return __('pages.bot_show.bot_notfound');
        } else {
            $connectedServer = $this->selectedBot->servers->pluck('name')->toArray();
            $connectedAdmin = $this->selectedBot->admins->pluck('username')->toArray();
            return
                __('pages.bot_show.selected_bot', ['botUsername' => $this->selectedBot->username]) . "\n---------------------------\n" .
                __('pages.bot_show.number_of_user', ['userCount' => $this->selectedBot->users_count]) . "\n---------------------------\n" .
                __('pages.bot_show.admin_list', ['admin_list' => '@' . implode("\n@", $connectedAdmin)]) . "\n---------------------------\n" .
                __('pages.bot_show.connected_server', ['connectedServer' => implode("\n", $connectedServer)]);
        }
    }

    protected function keyboard()
    {
        $actionButtons = [];
        if (!is_null($this->selectedBot)) {
            $botShowPage = (new PageDto())->setPage(self::class)->setId($this->id);
            $promptButton = (new PromptButton())->setPage($botShowPage)->forceShowValue();
            $booleanButton = (new BooleanButton())->setPage($botShowPage);
            $actionButton = (new ActionButton())->setPage($botShowPage);
            $actionButtons = [
                $promptButton->setTitle(__('pages.bot_show.name'))->setVariableName('n')->setVariableValue($this->selectedBot->name)->render(),
                $promptButton->setTitle(__('pages.bot_show.username'))->setVariableName('u')->setVariableValue($this->selectedBot->username)->render(),
                $promptButton->setTitle(__('pages.bot_show.token'))->setVariableName('t')->setVariableValue($this->selectedBot->token)->render(),
                $booleanButton->setTitle(__('pages.bot_show.status'))->setVariableName('a')->setVariableValue($this->selectedBot->is_active)->render(),
                $actionButton->setTitle(__('pages.server_show.delete_server'))->setActionName('d')->render(),
                $promptButton->setTitle(__('pages.bot_show.connect_to_admin'))->setVariableName('c')->setVariableValue(null)->forceShowValue(false)->render(),
                array_merge(
                    $actionButton->setTitle(__('pages.bot_show.get_webhook_data'))->setActionName('g')->render(),
                    $actionButton->setTitle(__('pages.bot_show.connect_to_telegram'))->setActionName('c')->render()
                ),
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

        if ($variableName == 'c') {
            return $this->connectToAdmin($user, $connectedBot, $this->selectedBot, $value);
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
            'c' => 'connectToTelegram',
            'g' => 'getWebhookData',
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
     * @throws TelegramSDKException
     */
    public function connectToTelegram(User $user, $connectedBot, ?string $id, $callbackQueryId): bool
    {
        $selectedBot = Bot::query()->where('username', $id)->first();
        if ($selectedBot->id == $connectedBot->id) {
            return $this->SameBotError($connectedBot, $user);
        }
        try {
            Telegram::bot($selectedBot->username)->deleteWebhook();
            $response = Telegram::bot($selectedBot->username)
                ->setWebhook(['url' => config('telegram.base_url') . '/' . $selectedBot->id . '/webhook']);
        } catch (Exception $exception) {
            if ($exception->getCode() == 404) {
                Telegram::bot($connectedBot->username)->answerCallbackQuery([
                    'callback_query_id' => $callbackQueryId,
                    'text' => __('pages.bot_show.invalidToken'),
                    'show_alert' => false
                ]);

                return false;
            }
        }
        Telegram::bot($connectedBot->username)->answerCallbackQuery([
            'callback_query_id' => $callbackQueryId,
            'text' => __('pages.bot_show.action_run') . "\n" . json_encode($response),
            'show_alert' => false
        ]);

        return true;
    }

    /**
     * @param User $user
     * @param $connectedBot
     * @param string|null $id
     * @param $callbackQueryId
     * @return true
     * @throws TelegramSDKException
     */
    public function getWebhookData(User $user, $connectedBot, ?string $id, $callbackQueryId): bool
    {
        $selectedBot = Bot::query()->where('username', $id)->first();
        try {
            $webhookInfo = Telegram::bot($selectedBot->username)->getWebhookInfo();
            Telegram::bot($connectedBot->username)->deleteMessage([
                'chat_id' => $user->account_id,
                'message_id' => $connectedBot->pivot->menu_message_id
            ]);
            $message = Telegram::bot($connectedBot->username)->sendMessage([
                'chat_id' => $user->account_id,
                'parse_mode' => 'HTML',
                'text' => __('pages.bot_show.action_run') . "\n" . $this->pp($webhookInfo->toArray())
            ]);
            dispatch(new TelegramDeleteMessageJob($connectedBot->username, $user->account_id, $message->get('message_id')))
                ->delay(now()->addSeconds(10))->onQueue('telegram');
        } catch (Exception $exception) {
            if ($exception->getCode() == 404) {
                $message = Telegram::bot($connectedBot->username)->sendMessage([
                    'chat_id' => $user->account_id,
                    'text' => __('pages.bot_show.invalidToken')
                ]);
                dispatch(new TelegramDeleteMessageJob($connectedBot->username, $user->account_id, $message->get('message_id')))
                    ->delay(now()->addSeconds(10))->onQueue('telegram');
                return false;
            }
        }
        return true;
    }

    private function pp($arr)
    {
        $retStr = '';
        if (is_array($arr)) {
            foreach ($arr as $key => $val) {
                if (is_array($val)) {
                    $retStr .= $key . ' => ' . pp($val) . "\n";
                } else {
                    $retStr .= $key . ' => ' . $val . "\n";
                }
            }
        }
        return $retStr;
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


    private function connectToAdmin(User $user, $connectedBot, Bot $selectedBot, ?string $value)
    {
        $searchField = (is_numeric($value)) ? 'account_id' : 'username';
        $searchUser = User::query()->where($searchField, $value)->first();
        $userConnectedToBot = $selectedBot->users()->where('account_id', $searchUser->account_id)->first();
        if (is_null($searchUser) || is_null($userConnectedToBot)) {
            $message = Telegram::bot($connectedBot->username)->sendMessage([
                'chat_id' => $user->account_id,
                'parse_mode' => 'HTML',
                'text' => __('pages.server_show.admin_not_found')
            ]);
            dispatch(new TelegramDeleteMessageJob($connectedBot->username, $user->account_id, $message->get('message_id')))
                ->delay(now()->addSeconds(15))->onQueue('telegram');

            return false;
        }
        $selectedBot->admins()->sync($searchUser);
        Telegram::bot($selectedBot->username)->sendMessage([
            'chat_id' => $searchUser->account_id,
            'parse_mode' => 'HTML',
            'text' => __('pages.bot_show.welcome_admin')
        ]);
        return true;
    }
}
