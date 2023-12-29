<?php

namespace App\Base;

use App\DTO\Telegram\RunActionRequestDto;
use App\Enums\Telegram\CallbackTypeEnum;
use App\Jobs\TelegramDeleteMessageJob;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\Exceptions\TelegramSDKException;
use Telegram\Bot\Laravel\Facades\Telegram;
use Telegram\Bot\Objects\CallbackQuery;

class TelegramPageManager
{
    public static array $pages;

    /**
     * @param string $classNameSpace
     * @return void
     * @throws Exception
     */
    public static function register(string $classNameSpace): void
    {
        /** @var TelegramPage $pageClass */
        $pageClass = resolve($classNameSpace);
        if (!$pageClass instanceof TelegramPage) {
            throw new Exception('error in inheritance class (' . $classNameSpace . ') page class must be extend TelegramPage class');
        }
        if (empty($pageClass->callBackKey)) {
            throw new Exception('callback key not defined in class (' . $classNameSpace . ')');
        }
        if (!empty(filter_var($pageClass->callBackKey, FILTER_SANITIZE_NUMBER_INT))) {
            throw new Exception('number not allowed in page key class (' . $classNameSpace . ')');
        }
        if (isset(self::$pages[$pageClass->callBackKey]) && $classNameSpace != self::$pages[$pageClass->callBackKey]) {
            throw new Exception('duplicate definition of callback key ' . $pageClass->callBackKey . ' on name space (' . $classNameSpace . ' , ' . self::$pages[$pageClass->callBackKey] . ')');
        }
        self::$pages[$pageClass->callBackKey] = $classNameSpace;
    }

    /**
     * @param string $callbackData
     * @return array
     * @throws Exception
     */
    public static function parseCallbackData(string $callbackData): array
    {
        $dataArray = explode('|', $callbackData);
        $callbackTypeEnum = CallbackTypeEnum::from($dataArray[0]);
        unset($dataArray[0]);
        $dto = $callbackTypeEnum->getDtoClass($dataArray);
        $pageClass = $callbackTypeEnum->getPageClass($dto);
        return [$dto, $pageClass, $callbackTypeEnum];
    }

    /**
     * @param User $user
     * @param $receiverBot
     * @param string|CallbackQuery $callbackQuery
     * @param string|null $messageId
     * @return void
     * @throws TelegramSDKException
     * @throws Exception
     */
    public static function processCallBackQuery(User $user, $receiverBot, string|CallbackQuery $callbackQuery, string $messageId = null): void
    {
        $data = ($callbackQuery instanceof CallbackQuery) ? $callbackQuery->data : $callbackQuery;
        /** @var TelegramPage $pageClass */
        list($dto, $pageClass, $callbackTypeEnum) = self::parseCallbackData($data);
        if (is_null($pageClass)) {
            $sendMessage = Telegram::bot($receiverBot->username)->sendMessage([
                'chat_id' => $user->account_id,
                'text' => __('telegram.please_register_page')
            ]);
            dispatch(new TelegramDeleteMessageJob($receiverBot->username, $user->account_id, $sendMessage->get('message_id')))
                ->delay(now()->addSeconds(10))->onQueue('telegram');
            return;
        }
        if(!in_array($user->accessLevel ,$pageClass->allowAccessLevel())){
            Log::critical('Access Denied : '.$user->accessLevel->value.' : '.class_basename($pageClass));
            $sendMessage = Telegram::bot($receiverBot->username)->sendMessage([
                'chat_id' => $user->account_id,
                'text' => __('telegram.access_denied')
            ]);
            dispatch(new TelegramDeleteMessageJob($receiverBot->username, $user->account_id, $sendMessage->get('message_id')))
                ->delay(now()->addSeconds(15))->onQueue('telegram');
            return;
        }
        if($receiverBot->pivot->last_state==$data){
            return;
        }
        $user->bot()->syncWithPivotValues($receiverBot->id, [
            'last_state' => $data,
            'menu_message_id' => $messageId
        ]);
        switch ($callbackTypeEnum->value) {
            case CallbackTypeEnum::PromptQuestion->value:
                $params = [
                    'chat_id' => $user->account_id,
                    'text' => $pageClass->getVariableMessage($dto->getVariableName()),
                    'reply_markup' => json_encode(['keyboard' => [
                        [['text' => __('telegram.cancel_button')]]
                    ], 'resize_keyboard' => true])
                ];
                $sendMessage = Telegram::bot($receiverBot->username)->sendMessage($params);
                $user->bot()->syncWithPivotValues($receiverBot->id, [
                    'last_state' => $data,
                    'prompt_message_id' => $sendMessage->get('message_id'),
                    'menu_message_id' => $messageId
                ]);
                break;
            case CallbackTypeEnum::ChangeStatus->value:
                $result = $pageClass->setVariable($user, $receiverBot, $dto->getId(), $dto->getVariableName(), $dto->getValue());
                $callbackQueryId = $callbackQuery->get('id');
                if (!is_null($callbackQueryId)) {
                    $alertMessage = $result ? __('telegram.change_parameter_success_alert') : __('telegram.change_parameter_error_alert');
                    Telegram::bot($receiverBot->username)->answerCallbackQuery([
                        'callback_query_id' => $callbackQueryId,
                        'text' => $alertMessage,
                        'show_alert' => false
                    ]);
                }
                $pageClass->process(
                    user: $user,
                    receiverBot: $receiverBot,
                    pageDto: $dto,
                    messageId: $messageId);
                break;
            case CallbackTypeEnum::RunAction->value:
                $methodName = $pageClass->getActionMethodName($dto->getActionName());
                $user->bot()->syncWithPivotValues($receiverBot->id, [
                    'last_state' => $data,
                    'menu_message_id' => $messageId
                ]);
                $request = (new RunActionRequestDto())
                    ->setUser($user)
                    ->setReceiverBot($receiverBot)
                    ->setId($dto->getId())
                    ->setCallbackQueryId($callbackQuery->get('id'))
                    ->setValue($dto->getValue());
                $result = $pageClass->{$methodName}($request);
                if ($result) {
                    $pageClass->process(
                        user: $user,
                        receiverBot: $receiverBot,
                        pageDto: $dto,
                        messageId: $messageId);
                }
                break;
            case CallbackTypeEnum::ChangePage->value:
                if(!is_null($receiverBot->pivot->prompt_message_id)){
                    dispatch_sync(new TelegramDeleteMessageJob($receiverBot->username, $user->account_id, $receiverBot->pivot->prompt_message_id));
                    $user->bot()->syncWithPivotValues($receiverBot->id, ['prompt_message_id' => null]);
                }
                $pageClass->process(user: $user,
                    receiverBot: $receiverBot,
                    pageDto: $dto,
                    messageId: $messageId);
                break;
        }
    }

    /**
     * @param string $callBackKey
     * @return TelegramPage|null
     */
    public static function getPageClass(string $callBackKey): ?TelegramPage
    {
        $isset = !isset(self::$pages[$callBackKey]);
        if ($isset) {
            return null;
        }

        return resolve(self::$pages[$callBackKey]);
    }

}
