<?php

namespace App\Base;

use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\Actions;
use Telegram\Bot\Exceptions\TelegramSDKException;
use Telegram\Bot\Laravel\Facades\Telegram;

class TelegramPageManager
{
    private static array $pages;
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
     * @param string $data
     * @param string|null $messageId
     * @return void
     * @throws TelegramSDKException
     */
    public static function processCallBackData(User $user, $connectedBot, string $data, string $messageId = null): void
    {
        $dataArray = explode(' ', $data);
        if ($dataArray[0] == 'Prompt') {
            $callBackKey = $dataArray[1];
            unset($dataArray[0], $dataArray[1]);
            $pageClass = self::getPageClass($callBackKey);
            $params = [
                'chat_id' => $user->account_id,
                'message_id' => $messageId,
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
            self::enterVariable($user, $connectedBot, $dataArray[1], $dataArray[2], $dataArray[3]);
            $pageClass->process($user, $connectedBot, [], $messageId);
        } else {
            $callBackKey = $dataArray[0];
            unset($dataArray[0]);
            $pageClass = self::getPageClass($callBackKey);
            if (is_null($pageClass)) {
                Log::info('Unknown callback key ', ['botUsername' => $connectedBot->username, 'callBackKey' => $callBackKey]);
                return;
            }
            $pageClass->process($user, $connectedBot, $dataArray);
        }
    }

    /**
     * @param User $user
     * @param $connectedBot
     * @param string $callBackKey
     * @param string $variableName
     * @param string $value
     * @return void
     */
    public static function enterVariable(User $user, $connectedBot, string $callBackKey, string $variableName, string $value): void
    {
        $pageClass = self::getPageClass($callBackKey);
        if (is_null($pageClass)) {
            Log::info('Unknown callback key ', ['botUsername' => $connectedBot->username, 'callBackKey' => $callBackKey]);
            return;
        }
        $pageClass->setVariable($user, $connectedBot, $variableName, $value);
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
