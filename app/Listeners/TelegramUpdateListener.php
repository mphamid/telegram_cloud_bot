<?php

namespace App\Listeners;

use App\Base\TelegramPageManager;
use App\Events\TelegramUpdateEvent;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\Exceptions\TelegramSDKException;
use Telegram\Bot\Laravel\Facades\Telegram;
use Telegram\Bot\Objects\CallbackQuery;
use Telegram\Bot\Objects\MessageEntity;

class TelegramUpdateListener
{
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
            $this->deleteLatestMessage($telegramUpdateEvent->botUsername, $telegramUpdateEvent);
            TelegramPageManager::processCallBackData($telegramUpdateEvent->botUsername, $callbackQuery->data);
            Log::info('callback ', [$callbackQuery->data]);
            return;
        }
        /** @var Collection $allEntities */
        $allEntities = $telegramUpdateEvent->update->getMessage()->get('entities');
        if (!is_null($allEntities)) {
            /** @var MessageEntity $messageEntity */
            $messageEntity = $allEntities->first();
            TelegramPageManager::processCallBackData($telegramUpdateEvent->botUsername, $mainMenuKey);
            Log::info('entities', [$messageEntity->type]);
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
                    'text' => 'حساب کاربری شما مجاز به استفاده از این ربات نیست'
                ]);
            return false;
        }
        return true;
    }

    /**
     * @param $botUsername
     * @param TelegramUpdateEvent $telegramUpdateEvent
     * @return void
     * @throws TelegramSDKException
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

}
