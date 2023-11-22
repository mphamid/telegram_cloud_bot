<?php

namespace App\Base;

use App\DTO\Telegram\Callback\ChangePageDto;
use App\DTO\Telegram\Callback\ChangeStatusDto;
use App\DTO\Telegram\Callback\PromptQuestionDto;
use App\Enums\Telegram\CallbackTypeEnum;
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
            throw new Exception('callback key not defined in  class (' . $classNameSpace . ')');
        }
        if (isset(self::$pages[$pageClass->callBackKey])) {
            throw new Exception('duplicate definition of callback key ' . $pageClass->callBackKey . ' on name space (' . $classNameSpace . ')');
        }
        self::$pages[$pageClass->callBackKey] = $classNameSpace;
    }

    /**
     * @param User $user
     * @param $connectedBot
     * @param string|CallbackQuery $callbackQuery
     * @param string|null $messageId
     * @return void
     * @noinspection PhpPossiblePolymorphicInvocationInspection
     * @throws TelegramSDKException
     * @throws Exception
     */
    public static function processCallBackQuery(User $user, $connectedBot, string|CallbackQuery $callbackQuery, string $messageId = null): void
    {
        $data = ($callbackQuery instanceof CallbackQuery) ? $callbackQuery->data : $callbackQuery;
        $dataArray = explode(' ', $data);
        $callbackTypeEnum = CallbackTypeEnum::from($dataArray[0]);
        $dto = $callbackTypeEnum->getDtoClass($dataArray[1]);
        $pageClass = $callbackTypeEnum->getPageClass($dto);
        switch ($callbackTypeEnum->value) {
            case CallbackTypeEnum::PromptQuestion->value:
                $params = [
                    'chat_id' => $user->account_id,
                    'text' => $pageClass->getVariableMessage($dto->getVariableName()),
                    'reply_markup' => json_encode(['keyboard' => [
                        [['text' => __('telegram.cancel_button')]]
                    ], 'resize_keyboard' => true])
                ];
                $sendMessage = Telegram::bot($connectedBot->username)->sendMessage($params);
                $user->bot()->syncWithPivotValues($connectedBot->id, [
                    'last_state' => $data,
                    'prompt_message_id' => $sendMessage->get('message_id'),
                    'menu_message_id' => $messageId
                ]);
                Log::debug('Send message', [$sendMessage]);
                break;
            case CallbackTypeEnum::ChangeStatus->value:
                $result = $pageClass->setVariable($user, $connectedBot, $dto->getVariableName(), $dto->getValue());
                $pageClass->process(
                    user: $user,
                    connectedBot: $connectedBot,
                    extraCallParameter: [],
                    messageId: $messageId);
                $callbackQueryId = $callbackQuery->get('id');
                if (!is_null($callbackQueryId)) {
                    $alertMessage = $result ? __('telegram.change_parameter_success_alert') : __('telegram.change_parameter_error_alert');
                    Telegram::bot($connectedBot->username)->answerCallbackQuery([
                        'callback_query_id' => $callbackQueryId,
                        'text' => $alertMessage,
                        'show_alert' => false
                    ]);
                }
                break;
            case CallbackTypeEnum::ChangePage->value:
                $pageClass->process($user, $connectedBot, $dataArray, $messageId);
                break;
        }
    }

    /**
     * @param User $user
     * @param $connectedBot
     * @param string $callBackKey
     * @param string $variableName
     * @param string $value
     * @return bool
     */
    public static function enterVariable(User $user, $connectedBot, string $callBackKey, string $variableName, string $value): bool
    {
        $pageClass = self::getPageClass($callBackKey);
        if (is_null($pageClass)) {
            Log::info('Unknown callback key ', ['botUsername' => $connectedBot->username, 'callBackKey' => $callBackKey]);
            return false;
        }
        return $pageClass->setVariable($user, $connectedBot, $variableName, $value);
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

    /**
     * @param string $buttonText
     * @param string $classNameSpace
     * @param string|null $id
     * @return array
     */
    public static function makeChangePageKey(string $buttonText, string $classNameSpace, string $id = null): array
    {
        $dto = (new ChangePageDto())->setPage($classNameSpace);
        if (!is_null($id)) {
            $dto->setId($id);
        }
        return ['text' => $buttonText, "callback_data" => $dto->toCallbackData()];
    }

    /**
     * @param string $buttonText
     * @param bool $status
     * @param string $classNameSpace
     * @param string $variableName
     * @return array
     */
    public static function makeBooleanKey(string $buttonText, bool $status, string $classNameSpace, string $variableName): array
    {
        $dto = (new ChangeStatusDto())->setPage($classNameSpace)->setVariableName($variableName)->setValue(!$status);
        return [
            ['text' => $status ? __('telegram.active') : __('telegram.inactive'), "callback_data" => $dto->toCallbackData()],
            ['text' => $buttonText . " :", "callback_data" => $dto->toCallbackData()]
        ];
    }

    /**
     * @param string $buttonText
     * @param string $classNameSpace
     * @param string $variableName
     * @param string|null $value
     * @return string[]
     */
    public static function makePromptKey(string $buttonText, string $classNameSpace, string $variableName, string $value = null): array
    {
        $dto = (new PromptQuestionDto())->setPage($classNameSpace)->setVariableName($variableName);
        if (!is_null($value)) {
            $returnArray[] = ['text' => $value, "callback_data" => $dto->toCallbackData()];
        }
        $returnArray[] = ['text' => $buttonText . (!is_null($value) ? " :" : ""), "callback_data" => $dto->toCallbackData()];
        return $returnArray;
    }
}
