<?php

namespace App\Listeners;

use App\Base\TelegramPageManager;
use App\Events\TelegramUpdateEvent;
use App\Models\Bot;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\Exceptions\TelegramSDKException;
use Telegram\Bot\Laravel\Facades\Telegram;
use Telegram\Bot\Objects\CallbackQuery;
use Telegram\Bot\Objects\MessageEntity;

class TelegramUpdateListener
{
    private User $user;
    private Bot $bot;
    private $connectedBot;
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * @param TelegramUpdateEvent $telegramUpdateEvent
     * @return void
     * @throws TelegramSDKException
     */
    public function handle(TelegramUpdateEvent $telegramUpdateEvent): void
    {
        if (!$this->checkUserAndBot($telegramUpdateEvent)) {
            return;
        }
        $mainMenuKey = 'MainMenu';
        if ($telegramUpdateEvent->botUsername == config('telegram.admin.bot_username')) {
            if (!$this->checkPermission($telegramUpdateEvent)) {
                return;
            }
            $mainMenuKey = 'AdminMainMenu';

        }
        /** @var CallbackQuery $callbackQuery */
        $callbackQuery = $telegramUpdateEvent->update->callbackQuery;
        if (!is_null($callbackQuery)) {
            $messageId = $telegramUpdateEvent->update->getMessage()->get('message_id');
            /*Telegram::bot($this->connectedBot->username)->sendChatAction([
                'chat_id' => $this->user->account_id,
                'action	' => Actions::TYPING
            ]);*/
//            $this->deleteLatestMessage($telegramUpdateEvent->botUsername, $telegramUpdateEvent);\
            TelegramPageManager::processCallBackData($this->user, $this->connectedBot, $callbackQuery->data, $messageId);
            Log::info('callback ', [$callbackQuery->data]);
            return;
        }
        /** @var Collection $allEntities */
        $allEntities = $telegramUpdateEvent->update->getMessage()->get('entities');
        if (!is_null($allEntities)) {
            /** @var MessageEntity $messageEntity */
            $messageEntity = $allEntities->first();
            TelegramPageManager::processCallBackData($this->user, $this->connectedBot, $mainMenuKey);
            Log::info('entities', [$messageEntity->type]);

            return;
        }

        $message = $telegramUpdateEvent->update->getMessage();
        if (!is_null($message->get('text'))) {
            if ($message->get('text') == __('telegram.cancel_button')) {
                Telegram::bot($telegramUpdateEvent->botUsername)
                    ->sendMessage([
                        'chat_id' => $telegramUpdateEvent->update->getChat()->get('id'),
                        'text' => __('telegram.back_to_menu'),
                        'reply_markup' => json_encode(['remove_keyboard' => true])
                    ]);

                $callbackData = explode(' ', $this->connectedBot->pivot->last_state)[1] ?? $mainMenuKey;
                $this->user->bot()->syncWithPivotValues($this->connectedBot->id, ['last_state' => null]);
                TelegramPageManager::processCallBackData($this->user, $this->connectedBot, $callbackData, $message->get('id'));

                return;
            }
            if (!empty($this->connectedBot->pivot->last_state)) {
                $stateArray = explode(' ', $this->connectedBot->pivot->last_state);
                $callbackData = $stateArray[1] ?? $mainMenuKey;
//                $this->deleteLatestMessage($telegramUpdateEvent->botUsername, $telegramUpdateEvent);
                TelegramPageManager::enterVariable($this->user, $this->connectedBot, $callbackData, $stateArray[2], $message->get('text'));
                TelegramPageManager::processCallBackData($this->user, $this->connectedBot, $callbackData, $message->get('message_id'));
            }

        }
    }

    /**
     * @param TelegramUpdateEvent $telegramUpdateEvent
     * @return bool
     * @throws TelegramSDKException
     */
    public function checkPermission(TelegramUpdateEvent $telegramUpdateEvent): bool
    {
        $chat = $telegramUpdateEvent->update->getChat();
        if (!empty($chat) && !in_array($chat->get('id'), config('telegram.admin.user_ids'))) {
            Telegram::bot($telegramUpdateEvent->botUsername)
                ->sendMessage([
                    'chat_id' => $chat->get('id'),
                    'text' => __('telegram.admin_access_denied')
                ]);

            return false;
        }

        return true;
    }

    /**
     * @param $botUsername
     * @param TelegramUpdateEvent $telegramUpdateEvent
     * @return void
     */
    public function deleteLatestMessage($botUsername, TelegramUpdateEvent $telegramUpdateEvent): void
    {
        $chat = $telegramUpdateEvent->update->getChat();
        $message = $telegramUpdateEvent->update->getMessage();
        if (!empty($chat) && !empty($message)) {
            try {
                Telegram::bot($botUsername)->deleteMessage([
                    'chat_id' => $chat->get('id'),
                    'message_id' => $message->get('message_id')
                ]);
            } catch (\Exception $exception) {

            }
        }
    }

    /**
     * @param TelegramUpdateEvent $telegramUpdateEvent
     * @return bool
     * @throws TelegramSDKException
     */
    private function checkUserAndBot(TelegramUpdateEvent $telegramUpdateEvent): bool
    {
        $chat = $telegramUpdateEvent->update->getChat();
        if ($chat->get('type') != 'private') {
            Telegram::bot($telegramUpdateEvent->botUsername)
                ->sendMessage([
                    'chat_id' => $chat->get('id'),
                    'text' => __('telegram.only_private_message')
                ]);
            return false;
        }
        $userArray = [
            "account_id" => $chat->get('id'),
            "first_name" => $chat->get('first_name'),
            "last_name" => $chat->get('last_name'),
            "username" => $chat->get('username')
        ];
        $this->user = User::firstOrCreate($userArray, $userArray);
        $this->bot = Bot::query()->where('username', $telegramUpdateEvent->botUsername)->first();
        if (!$this->bot->is_active) {
            Telegram::bot($telegramUpdateEvent->botUsername)
                ->sendMessage([
                    'chat_id' => $chat->get('id'),
                    'text' => __('telegram.disable_bot')
                ]);

            return false;
        }
        $this->connectedBot = $this->user->bot()->where('username', $telegramUpdateEvent->botUsername)->first();
        if (is_null($this->connectedBot)) {
            $this->user->bot()->attach($this->bot->id, ['is_active' => true]);
            return true;
        }
        if (!$this->connectedBot->pivot->is_active) {
            Telegram::bot($telegramUpdateEvent->botUsername)
                ->sendMessage([
                    'chat_id' => $chat->get('id'),
                    'text' => __('telegram.user_deactivate')
                ]);

            return false;
        }

        return true;
    }

}
