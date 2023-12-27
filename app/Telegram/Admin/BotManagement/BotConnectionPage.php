<?php

namespace App\Telegram\Admin\BotManagement;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ActionButton;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\DTO\Telegram\RunActionRequestDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Jobs\TelegramDeleteMessageJob;
use App\Models\Bot;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\Exceptions\TelegramSDKException;
use Telegram\Bot\Laravel\Facades\Telegram;

class BotConnectionPage extends TelegramPage
{
    public string $callBackKey = "BC";
    private ?bot $selectedBot;
    private ?string $id;

    public function __construct()
    {
        $this->variableMessage = [
            'ca' => __('pages.bot_show.prompt.connect_to_admin'),
            'da' => __('pages.bot_show.prompt.connect_to_admin')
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

        if ($variableName == 'ca') {
            return $this->connectToAdmin($user, $receiverBot, $this->selectedBot, $value);
        }
        if ($variableName == 'da') {
            return $this->disconnectAdmin($user, $receiverBot, $this->selectedBot, $value);
        }
        if ($this->selectedBot->id == $receiverBot->id && $variableName != 'n') {
            return $this->SameBotError($receiverBot, $user);
        }
        return false;
    }

    /**
     * @param User $user
     * @param $receiverBot
     * @param Bot $selectedBot
     * @param string|null $value
     * @return bool
     * @throws TelegramSDKException
     */
    private function connectToAdmin(User $user, $receiverBot, Bot $selectedBot, ?string $value): bool
    {
        $searchUser = $this->searchConnectedAdmin($value, $selectedBot, $receiverBot, $user);
        if (is_null($searchUser)) {
            return false;
        }
        $selectedBot->admins()->syncWithoutDetaching($searchUser);
        Telegram::bot($selectedBot->username)->sendMessage([
            'chat_id' => $searchUser->account_id,
            'parse_mode' => 'HTML',
            'text' => __('pages.bot_show.connect_admin_message')
        ]);
        return true;
    }

    /**
     * @param User $user
     * @param $receiverBot
     * @param Bot $selectedBot
     * @param string|null $value
     * @return bool
     * @throws TelegramSDKException
     */
    private function disconnectAdmin(User $user, $receiverBot, Bot $selectedBot, ?string $value): bool
    {
        $searchUser = $this->searchConnectedAdmin($value, $selectedBot, $receiverBot, $user);
        if (is_null($searchUser)) {
            return false;
        }
        $selectedBot->admins()->detach($searchUser);
        Telegram::bot($selectedBot->username)->sendMessage([
            'chat_id' => $searchUser->account_id,
            'parse_mode' => 'HTML',
            'text' => __('pages.bot_show.disconnect_admin_message')
        ]);
        return true;
    }

    /**
     * @param $receiverBot
     * @param User $user
     * @return false
     * @throws TelegramSDKException
     */
    public function SameBotError($receiverBot, User $user): bool
    {
        $message = Telegram::bot($receiverBot->username)->sendMessage([
            'chat_id' => $user->account_id,
            'text' => __('pages.bot_show.can_not_edit_current_bot')
        ]);
        dispatch(new TelegramDeleteMessageJob($receiverBot->username, $user->account_id, $message->get('message_id')))
            ->delay(now()->addSeconds(10))->onQueue('telegram');
        return false;
    }

    /**
     * @param string $getActionName
     * @return string
     */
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
     * @param RunActionRequestDto $request
     * @return true
     * @throws TelegramSDKException
     */
    public function connectToTelegram(RunActionRequestDto $request): bool
    {
        loadBotConfiguration();
        $selectedBot = Bot::query()->where('username', $request->getId())->first();
        if ($selectedBot->id == $request->getReceiverBot()->id) {
            return $this->SameBotError($request->getReceiverBot(), $request->getUser());
        }
        try {
            if(empty($selectedBot->token)){
                throw new Exception(__('pages.bot_show.token_not_set'));
            }
            Telegram::bot($selectedBot->username)->deleteWebhook();
            $response = Telegram::bot($selectedBot->username)
                ->setWebhook(['url' => config('telegram.base_url') . '/' . $selectedBot->id . '/webhook']);
        } catch (Exception $exception) {
            $message = ($exception->getCode() == 404)
                ? __('pages.bot_show.invalidToken')
                : $exception->getMessage();
            Telegram::bot($request->getReceiverBot()->username)->answerCallbackQuery([
                'callback_query_id' => $request->getCallbackQueryId(),
                'text' => $message,
                'show_alert' => false
            ]);

            return false;
        }
        try {
            Telegram::bot($request->getReceiverBot()->username)->answerCallbackQuery([
                'callback_query_id' => $request->getCallbackQueryId(),
                'text' => __('pages.bot_show.action_run') . "\n" . json_encode($response),
                'show_alert' => false
            ]);
        } catch (Exception $exception) {
            Log::critical('Connect bot to telegram call back :',[$exception]);
        }

        return true;
    }

    /**
     * @param RunActionRequestDto $request
     * @return true
     * @throws TelegramSDKException
     */
    public function getWebhookData(RunActionRequestDto $request): bool
    {
        $selectedBot = Bot::query()->where('username', $request->getId())->first();
        try {
            if(empty($selectedBot->token)){
                throw new Exception(__('pages.bot_show.token_not_set'));
            }
            $webhookInfo = Telegram::bot($selectedBot->username)->getWebhookInfo();
            Telegram::bot($request->getReceiverBot()->username)->deleteMessage([
                'chat_id' => $request->getUser()->account_id,
                'message_id' => $request->getReceiverBot()->pivot->menu_message_id
            ]);
            $message = Telegram::bot($request->getReceiverBot()->username)->sendMessage([
                'chat_id' => $request->getUser()->account_id,
                'parse_mode' => 'HTML',
                'text' => __('pages.bot_show.action_run') . "\n" . $this->pp($webhookInfo->toArray())
            ]);
            dispatch(new TelegramDeleteMessageJob($request->getReceiverBot()->username, $request->getUser()->account_id, $message->get('message_id')))
                ->delay(now()->addSeconds(10))->onQueue('telegram');
        } catch (Exception $exception) {
            $message = ($exception->getCode() == 404)
                ? __('pages.bot_show.invalidToken')
                : $exception->getMessage();
            Telegram::bot($request->getReceiverBot()->username)->answerCallbackQuery([
                'callback_query_id' => $request->getCallbackQueryId(),
                'text' => $message,
                'show_alert' => false
            ]);

            return false;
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
     * @param string|null $value
     * @param Bot $selectedBot
     * @param $receiverBot
     * @param User $user
     * @return User|null
     * @throws TelegramSDKException
     */
    public function searchConnectedAdmin(?string $value, Bot $selectedBot, $receiverBot, User $user): ?User
    {
        $searchField = (is_numeric($value)) ? 'account_id' : 'username';
        $searchUser = User::query()->where($searchField, str_replace('@', '', $value))->first();
        if (is_null($searchUser)) {
            $message = Telegram::bot($receiverBot->username)->sendMessage([
                'chat_id' => $user->account_id,
                'parse_mode' => 'HTML',
                'text' => __('pages.server_show.admin_not_found')
            ]);
            dispatch(new TelegramDeleteMessageJob($receiverBot->username, $user->account_id, $message->get('message_id')))
                ->delay(now()->addSeconds(15))->onQueue('telegram');

            return null;
        }
        return $searchUser;
    }

    protected function replyMessage(): string
    {
        $this->selectedBot = Bot::query()->with('servers')->withCount('users')->where('username', $this->id)->first();
        return (new BotShowPage())->botDetail($this->selectedBot, $this->user);
    }

    protected function keyboard()
    {
        $actionButtons = [];
        if (!is_null($this->selectedBot)) {
            $botShowPage = (new PageDto())->setPage(self::class)->setId($this->id);
            $promptButton = (new PromptButton())->setPage($botShowPage);
            $actionButton = (new ActionButton())->setPage($botShowPage);
            $editBotPage = (new PageDto())->setPage(BotShowPage::class)->setId($this->id);
            $connectToServerPage = (new PageDto())->setPage(BotConnectToServerPage::class)->setId($this->id);
            $disconnectToServerPage = (new PageDto())->setPage(BotDisconnectServerPage::class)->setId($this->id);

            $actionButtons = [
                array_merge(
                    $promptButton->setTitle(__('pages.bot_show.disconnect_admin'))->setVariableName('da')->setVariableValue(null)->forceShowValue(false)->render(),
                    $promptButton->setTitle(__('pages.bot_show.connect_to_admin'))->setVariableName('ca')->setVariableValue(null)->forceShowValue(false)->render()
                ),
                [
                    (new ChangePageButton())->setTitle(__('pages.bot_show.disconnect_server'))->setPage($disconnectToServerPage)->render(),
                    (new ChangePageButton())->setTitle(__('pages.bot_show.connect_to_server'))->setPage($connectToServerPage)->render()
                ],
                array_merge(
                    $actionButton->setTitle(__('pages.bot_show.get_webhook_data'))->setActionName('g')->render(),
                    $actionButton->setTitle(__('pages.bot_show.connect_to_telegram'))->setActionName('c')->render()
                ),
            ];
            $actionButtons[] = array_merge(
                $actionButton->setTitle(__('pages.bot_show.delete_bot'))->setActionName('d')->render(),
                [(new ChangePageButton())->setTitle(__('pages.bot_show.back_to_bot_edit'))->setPage($editBotPage)->render()]
            );
        }
        return (new BotShowPage())->appendNavigationButtons($actionButtons, $this->user);
    }

    /**
     * @param RunActionRequestDto $request
     * @return true
     */
    public function deleteBot(RunActionRequestDto $request): bool
    {
        $selectedBot = Bot::query()->where('username', $request->getId())->withCount('users')->first();
        try {
            if ($selectedBot->users_count > 0) {
                $message = Telegram::bot($request->getReceiverBot()->username)->sendMessage([
                    'chat_id' => $request->getUser()->account_id,
                    'parse_mode' => 'HTML',
                    'text' => __('pages.bot_show.delete_limitation', ['user_num' => $selectedBot->users_count])
                ]);
                dispatch(new TelegramDeleteMessageJob($request->getReceiverBot()->username, $request->getUser()->account_id, $message->get('message_id')))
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
