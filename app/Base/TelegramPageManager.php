<?php

namespace App\Base;

use App\DTO\Telegram\Callback\ChangePageDto;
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
     * @param string $callBackData
     * @return void
     * @throws TelegramSDKException
     */
    public static function process(/*User $user, $connectedBot,*/ string $callBackData)
    {
        $dataArray = explode(' ', $callBackData);
        switch ($dataArray[0]) {
            case CallbackTypeEnum::ChangePage->value :
                $changePageDto = new ChangePageDto(json_decode($dataArray[1],true));
                $pageClass = self::getPageClass($changePageDto->getPageKey());
                if (is_null($pageClass)) {
//                    Log::info('Unknown callback key ', ['botUsername' => $connectedBot->username, 'callBackKey' => $changePageDtp->getPageKey()]);
                    return;
                }
                return 'change page';
//                $pageClass->process($user, $connectedBot, $changePageDtp->getId(), '$messageId');
                break;

        };

    }
    /**
     * @param User $user
     * @param $connectedBot
     * @param string|CallbackQuery $callbackQuery
     * @param string|null $messageId
     * @return void
     * @throws TelegramSDKException
     */
    public static function processCallBackQuery(User $user, $connectedBot, string|CallbackQuery $callbackQuery, string $messageId = null): void
    {
        $data = ($callbackQuery instanceof CallbackQuery) ? $callbackQuery->data : $callbackQuery;
        $dataArray = explode(' ', $data);
        if ($dataArray[0] == 'Prompt') {
            $callBackKey = $dataArray[1];
            unset($dataArray[0], $dataArray[1]);
            $pageClass = self::getPageClass($callBackKey);
            $params = [
                'chat_id' => $user->account_id,
                'text' => $pageClass->getVariableMessage($dataArray[2]),
                'reply_markup' => json_encode(['keyboard' => [
                    [['text' => __('telegram.cancel_button')]]
                ], 'resize_keyboard' => true])
            ];

            $user->bot()->syncWithPivotValues($connectedBot->id, ['last_state' => $data]);
//            Telegram::bot($connectedBot->username)->editMessageText($params);
            Telegram::bot($connectedBot->username)->sendMessage($params);
        } else if ($dataArray[0] == 'ChangeStatus') {
            $pageClass = self::getPageClass($dataArray[1]);
            $result = self::enterVariable(
                user: $user,
                connectedBot: $connectedBot,
                callBackKey: $dataArray[1],
                variableName: $dataArray[2],
                value: $dataArray[3]);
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
        } else {
            $callBackKey = $dataArray[0];
            unset($dataArray[0]);
            $pageClass = self::getPageClass($callBackKey);
            if (is_null($pageClass)) {
                Log::info('Unknown callback key ', ['botUsername' => $connectedBot->username, 'callBackKey' => $callBackKey]);
                return;
            }
            $pageClass->process($user, $connectedBot, $dataArray, $messageId);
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
    private static function getPageClass(string $callBackKey): ?TelegramPage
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
     * @param array $parameters
     * @return array
     */
    public static function makePageKey(string $buttonText, string $classNameSpace, array $parameters = []): array
    {
        $callBackKey = array_search($classNameSpace, self::$pages);
        if (empty($callBackKey)) {
            Log::critical('class (' . $classNameSpace . ') not register in page manager ,please register in AppServiceProvider');
            $callBackKey = 'MainMenu';
        }
        if (!empty($parameters)) {
            $callBackKey .= ' ' . implode(' ', $parameters);
        }
        return ['text' => $buttonText, "callback_data" => $callBackKey];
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
        $callBackKey = array_search($classNameSpace, self::$pages);
        if (empty($callBackKey)) {
            Log::critical('class (' . $classNameSpace . ') not register in page manager ,please register in AppServiceProvider');
            $callBackKey = 'MainMenu';
        }
        $callBackData = 'ChangeStatus ' . $callBackKey . ' ' . $variableName . ' ' . (!$status);
        return [
            ['text' => $status ? __('telegram.active') : __('telegram.inactive'), "callback_data" => $callBackData],
            ['text' => $buttonText, "callback_data" => $callBackData]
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
        $callBackKey = array_search($classNameSpace, self::$pages);
        if (empty($callBackKey)) {
            Log::critical('class (' . $classNameSpace . ') not register in page manager ,please register in AppServiceProvider');
            $callBackKey = 'MainMenu';
        }
        $callBackData = 'Prompt ' . $callBackKey . ' ' . $variableName;
        if (!is_null($value)) {
            $returnArray[] = ['text' => $value, "callback_data" => $callBackData];
        }
        $returnArray[] = ['text' => $buttonText, "callback_data" => $callBackData];
        return $returnArray;
    }
}
