<?php

namespace App\Listeners;

use App\Base\TelegramPageManager;
use App\DTO\Telegram\Callback\ChangePageDto;
use App\DTO\Telegram\SendPhotoRequestDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Events\TelegramUpdateEvent;
use App\Models\Bot;
use App\Models\User;
use App\Services\Wallet\WalletRepository;
use App\Telegram\AdminMainMenuPage;
use App\Telegram\ClientMainMenuPage;
use App\Telegram\ResellerMainMenuPage;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\BotsManager;
use Telegram\Bot\Exceptions\TelegramSDKException;
use Telegram\Bot\Laravel\Facades\Telegram;
use Telegram\Bot\Objects\CallbackQuery;
use Telegram\Bot\Objects\Message;

class TelegramUpdateListener
{
    private User $user;

    private ?Model $bot;

    private Bot $receiverBot;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
    }

    /**
     * @throws TelegramSDKException
     * @throws Exception
     */
    public function handle(TelegramUpdateEvent $telegramUpdateEvent): void
    {
        if (!$this->checkUserAndBot($telegramUpdateEvent)) {
            return;
        }
        if ($telegramUpdateEvent->botUsername == config('telegram.admin.bot_username')) {
            if (!$this->checkAdminPermission($telegramUpdateEvent)) {
                return;
            }
            $this->user->accessLevel = AccessLevelEnum::Admin;
            $firstPageDto = (new ChangePageDto())->setPage(AdminMainMenuPage::class);
        } else {
            if ($this->isResellerUser($telegramUpdateEvent)) {
                $this->user->accessLevel = AccessLevelEnum::Reseller;
                $firstPageDto = (new ChangePageDto())->setPage(ResellerMainMenuPage::class);
            } else {
                $this->user->accessLevel = AccessLevelEnum::Client;
                $firstPageDto = (new ChangePageDto())->setPage(ClientMainMenuPage::class);
            }
        }
        /*****************Click to Button****************/
        /** @var CallbackQuery $callbackQuery */
        $callbackQuery = $telegramUpdateEvent->update->callbackQuery;
        if (!is_null($callbackQuery)) {
            $text = '';
            if (is_int(strpos($callbackQuery->data, '|'))) {
                $messageId = $telegramUpdateEvent->update->getMessage()->get('message_id');
                TelegramPageManager::processCallBackQuery($this->user, $this->receiverBot, $callbackQuery, $messageId);
            } else {
                $text = $callbackQuery->data;
            }
            try {
                Telegram::bot($telegramUpdateEvent->botUsername)
                    ->answerCallbackQuery(['callback_query_id' => $callbackQuery->get('id'), 'text' => $text, 'show_alert' => false]);
            } catch (Exception $exception) {
            }

            return;
        }
        /******************Enter Command*****************/
        /** @var Collection $allEntities */
        $allEntities = $telegramUpdateEvent->update->getMessage()->get('entities');
        if (!is_null($allEntities) && $allEntities->first()->type == 'bot_command') {
            TelegramPageManager::processCallBackQuery($this->user, $this->receiverBot, $firstPageDto->toCallbackData());

            return;
        }
        /*******************Enter Text******************/
        $message = $telegramUpdateEvent->update->getMessage();
        $botUsername = $telegramUpdateEvent->botUsername;
        $chatId = $telegramUpdateEvent->update->getChat()->get('id');
        if (!is_null($message->get('text'))) {
            $this->deleteMessage($botUsername, $chatId, $message->get('message_id')); // delete enter message
            $this->deleteMessage($botUsername, $chatId, $this->receiverBot->pivot->prompt_message_id); // delete prompt message
            [$dto, $pageClass, $callbackTypeEnum] = TelegramPageManager::parseCallbackData($this->receiverBot->pivot->last_state);
            $pageDto = (new ChangePageDto())->setPageKey($dto->getPageKey())->setId($dto->getId());
            if (!is_null($this->user->accessLevel) && !in_array($this->user->accessLevel, $pageClass->allowAccessLevel())) {
                Log::critical('Access Denied : ' . $this->user->accessLevel->value . ' : ' . class_basename($pageClass));
                alert(
                    botUsername: $this->receiverBot->username,
                    accountId: $this->user->account_id,
                    message: __('telegram.access_denied')
                );

                return;
            }
            // Click Cancel Button
            if ($message->get('text') == __('telegram.cancel_button')) {
                $message = $this->removeKeyboard($botUsername, $chatId);
                $this->deleteMessage($botUsername, $chatId, $message->get('message_id'));
                $this->user->bot()->updateExistingPivot($this->receiverBot->id, ['last_state' => null, 'prompt_message_id' => null, 'menu_message_id' => null]);
                TelegramPageManager::processCallBackQuery($this->user, $this->receiverBot, $pageDto->toCallbackData(), $this->receiverBot->pivot->menu_message_id);

                return;
            }
            // Response prompt
            if (!empty($this->receiverBot->pivot->last_state)) {
                [$dto, $pageClass, $callbackTypeEnum] = TelegramPageManager::parseCallbackData($this->receiverBot->pivot->last_state);
                $result = false;
                try {
                    $result = $pageClass->setVariable($this->user, $this->receiverBot, $dto->getId(), $dto->getVariableName(), $message->get('text'));
                } catch (Exception $exception) {
                    alert(
                        botUsername: $botUsername,
                        accountId: $chatId,
                        message: '❗️ <b>' . $exception->getMessage() . '</b> ❗️',
                        timeout: 5
                    );

                    // you can track user message in this block
                    return;
                }
                if ($result) {
                    TelegramPageManager::processCallBackQuery($this->user, $this->receiverBot, $pageDto->toCallbackData(), $this->receiverBot->pivot->menu_message_id);
                }
            }

        }
        /******************Upload Photo******************/
        $photos = $message->get('photo');
        if (!is_null($photos)) {
            if (!empty($this->receiverBot->pivot->last_state)) {
                [$dto, $pageClass, $callbackTypeEnum] = TelegramPageManager::parseCallbackData($this->receiverBot->pivot->last_state);
                try {
                    $request = (new SendPhotoRequestDto())
                        ->setUser($this->user)
                        ->setReceiverBot($this->receiverBot)
                        ->setId($dto->getId())
                        ->setPromptQuestionDto($dto)
                        ->setPhotos($photos)
                        ->setCaption($message->get('caption'));
                    $result = $pageClass->receivePhoto($request);
                } catch (Exception $exception) {
                    alert(
                        botUsername: $botUsername,
                        accountId: $chatId,
                        message: '❗️ <b>' . $exception->getMessage() . '</b> ❗️',
                        timeout: 5
                    );
                    return;
                }
                if ($result) {
                    $pageDto = (new ChangePageDto())->setPageKey($dto->getPageKey())->setId($dto->getId());
                    $this->deleteMessage($botUsername, $chatId, $message->get('message_id'));
                    TelegramPageManager::processCallBackQuery($this->user, $this->receiverBot, $pageDto->toCallbackData(), $this->receiverBot->pivot->menu_message_id);
                }
            }
        }
    }

    /**
     * @throws TelegramSDKException
     */
    private function checkUserAndBot(TelegramUpdateEvent $telegramUpdateEvent): bool
    {
        // Check bot register in singleton botManager
        $botManager = resolve(BotsManager::class);
        $botCount = Cache::rememberForever('botCount', function () {
            return Bot::query()->where('token', '<>', '')->count();
        });
        if (count($botManager->getBots()) != $botCount) {
            loadBotConfiguration();
            App::forgetInstance(BotsManager::class);
            App::singleton(BotsManager::class, static fn ($app): BotsManager => (new BotsManager(config('telegram')))->setContainer($app));
        }
        $chat = $telegramUpdateEvent->update?->getChat();
        if ($chat->isEmpty()) {
            return false;
        }

        if ($chat->get('type') != 'private') {
            Telegram::bot($telegramUpdateEvent->botUsername)
                ->sendMessage([
                    'chat_id' => $chat->get('id'),
                    'text' => __('telegram.only_private_message'),
                ]);

            return false;
        }
        $userArray = [
            'account_id' => $chat->get('id'),
            'first_name' => $chat->get('first_name'),
            'last_name' => $chat->get('last_name'),
            'username' => $chat->get('username'),
        ];
        $this->user = User::firstOrCreate(['account_id' => $chat->get('id')], $userArray);
        $this->bot = Bot::query()->where('username', $telegramUpdateEvent->botUsername)->first();
        if (!$this->bot->is_active) {
            Telegram::bot($telegramUpdateEvent->botUsername)
                ->sendMessage([
                    'chat_id' => $chat->get('id'),
                    'text' => __('telegram.disable_bot'),
                ]);

            return false;
        }
        $receiverBot = $this->user->bot()->where('username', $telegramUpdateEvent->botUsername)->first();
        if (is_null($receiverBot)) {
            $this->user->bot()->syncWithoutDetaching($this->bot->id);
            $this->receiverBot = $this->user->bot()->where('username', $telegramUpdateEvent->botUsername)->first();
            if ($this->receiverBot->user_first_credit > 0) {
                try {
                    DB::connection('mysql')->beginTransaction();
                    $walletService = resolve(WalletRepository::class);
                    $walletService->increaseUserWallet(
                        bot: $this->receiverBot,
                        user: $this->user,
                        amount: $this->receiverBot->user_first_credit,
                        morph: $this->receiverBot
                    );
                    DB::connection('mysql')->commit();
                } catch (\Throwable $exception) {
                    Log::critical('manual increase user wallet by reseller', [$exception]);
                    DB::rollBack();
                    return false;
                }
            }
            return true;
        }
        $this->receiverBot = $receiverBot;
        if (!$this->receiverBot->pivot->is_active) {
            Telegram::bot($telegramUpdateEvent->botUsername)
                ->sendMessage([
                    'chat_id' => $chat->get('id'),
                    'text' => __('telegram.user_deactivate'),
                ]);

            return false;
        }

        return true;
    }

    /**
     * @throws TelegramSDKException
     */
    public function checkAdminPermission(TelegramUpdateEvent $telegramUpdateEvent): bool
    {
        $chat = $telegramUpdateEvent->update->getChat();
        if (!empty($chat) && !in_array($chat->get('id'), config('telegram.admin.user_ids'))) {
            Telegram::bot($telegramUpdateEvent->botUsername)
                ->sendMessage([
                    'chat_id' => $chat->get('id'),
                    'text' => __('telegram.admin_access_denied'),
                ]);

            return false;
        }

        return true;
    }

    private function isResellerUser(TelegramUpdateEvent $telegramUpdateEvent): bool
    {
        $chat = $telegramUpdateEvent->update->getChat();
        $bot = Bot::query()->where('username', $telegramUpdateEvent->botUsername)->first();
        if (is_null($bot)) {
            return false;
        }
        $adminUser = $bot->admins()->where('account_id', $chat->get('id'))->first();
        if (!empty($chat) && !is_null($adminUser)) {
            return (bool)$adminUser->pivot->is_active;
        }

        return false;
    }

    private function deleteMessage(string $botUsername, string $chatId, ?string $messageId, bool $logException = false): void
    {
        if (is_null($messageId)) {
            return;
        }
        try {
            Telegram::bot($botUsername)->deleteMessage([
                'chat_id' => $chatId,
                'message_id' => $messageId,
            ]);
        } catch (Exception $exception) {
            if ($logException) {
                Log::critical('exception in delete message : ' . $exception->getMessage());
            }
        }
    }

    /**
     * @throws TelegramSDKException
     */
    public function removeKeyboard(string $botUsername, int $chatId): Message
    {
        return Telegram::bot($botUsername)
            ->sendMessage([
                'chat_id' => $chatId,
                'text' => __('telegram.back_to_menu'),
                'reply_markup' => json_encode(['remove_keyboard' => true]),
            ]);
    }

    public function deleteLatestMessage($botUsername, TelegramUpdateEvent $telegramUpdateEvent): void
    {
        $chat = $telegramUpdateEvent->update->getChat();
        $message = $telegramUpdateEvent->update->getMessage();
        if (!empty($chat) && !empty($message)) {
            try {
                Telegram::bot($botUsername)->deleteMessage([
                    'chat_id' => $chat->get('id'),
                    'message_id' => $message->get('message_id'),
                ]);
            } catch (Exception $exception) {

            }
        }
    }
}
