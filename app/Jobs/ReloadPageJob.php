<?php

namespace App\Jobs;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\DTO\Telegram\Callback\ChangePageDto;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ReloadPageJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(private readonly TelegramPage $telegramPage)
    {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        list($dto, $pageClass, $callbackTypeEnum) = TelegramPageManager::parseCallbackData($this->telegramPage->receiverBot->last_state);
        if (!$this->telegramPage instanceof $pageClass) {
            return;
        }

        TelegramPageManager::getPageClass($this->telegramPage->callBackKey)
            ->process(
                user: $this->telegramPage->user,
                receiverBot: $this->telegramPage->receiverBot,
                pageDto: (new ChangePageDto())->setPage(self::class)->setId($this->telegramPage->pageDto->getId()),
                messageId: $this->telegramPage->receiverBot->pivot->menu_message_id
            );
    }
}
