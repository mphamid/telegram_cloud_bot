<?php

namespace App\Enums\Telegram;

use App\Base\CallbackBaseDto;
use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\DTO\Telegram\Callback\ChainQuestionDto;
use App\DTO\Telegram\Callback\ChangePageDto;
use App\DTO\Telegram\Callback\ChangeStatusDto;
use App\DTO\Telegram\Callback\PromptQuestionDto;
use App\DTO\Telegram\Callback\RunActionDto;
use Exception;
use Illuminate\Support\Facades\Log;

enum CallbackTypeEnum: string
{
    case ChangePage = 'cp';
    case ChangeStatus = 'cs';
    case PromptQuestion = 'pq';
    case RunAction = 'ra';
    case ChainQuestion = 'cq';

    /**
     * @param CallbackBaseDto $dto
     * @return TelegramPage|null
     */
    public function getPageClass(CallbackBaseDto $dto): ?TelegramPage
    {
        $pageClass = TelegramPageManager::getPageClass($dto->getPageKey());
        if (is_null($pageClass)) {
            Log::info('Unknown callback key ', ['pageKey' => $dto->getPageKey()]);
        }

        return $pageClass;
    }

    /**
     * @param string $dtoJson
     * @return CallbackBaseDto
     * @throws Exception
     */
    public function getDtoClass(string $dtoJson): CallbackBaseDto
    {
        Log::debug('make dto class with ' . $dtoJson);
        $dtoArray = json_decode($dtoJson, true);
        return match ($this) {
            self::ChangePage => new ChangePageDto($dtoArray),
            self::ChangeStatus => new ChangeStatusDto($dtoArray),
            self::PromptQuestion => new PromptQuestionDto($dtoArray),
            self::RunAction => new RunActionDto($dtoArray),
            self::ChainQuestion => new ChainQuestionDto($dtoArray)
        };
    }
}
