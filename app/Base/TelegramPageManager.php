<?php

namespace App\Base;

use Exception;
use Illuminate\Support\Facades\Log;

class TelegramPageManager
{
    private static array $pages;

    /**
     * @param string $classNameSpace
     * @return void
     * @throws Exception
     */
    public static function register(string $classNameSpace)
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

    public static function processCallBackData(string $botUsername, string $data): void
    {
        $dataArray = explode(' ', $data);
        $callBackKey = $dataArray[0];
        unset($dataArray[0]);
        $pageClass = self::getPageClass($callBackKey);
        if (is_null($pageClass)) {
            Log::info('Unknown callback key ', ['botUsername' => $botUsername, 'callBackKey' => $callBackKey]);
            return;
        }
        $pageClass->process($botUsername, $dataArray);
    }

    private static function getPageClass(string $callBackKey): ?TelegramPage
    {
        $isset = !isset(self::$pages[$callBackKey]);
        if ($isset) {
            return null;
        }

        return resolve(self::$pages[$callBackKey]);
    }

    public static function makeKey(string $text, string $classNameSpace, array $parameters = []): array
    {
        $callBackKey = array_search($classNameSpace, self::$pages);
        if (empty($callBackKey)) {
            Log::critical('class (' . $classNameSpace . ') not register in page manager ,please register in AppServiceProvider');
            $callBackKey = 'MainMenu';
        }
        if (!empty($parameters)) {
            $callBackKey .= ' ' . implode(' ', $parameters);
        }
        return ['text' => $text, "callback_data" => $callBackKey];
    }
}
