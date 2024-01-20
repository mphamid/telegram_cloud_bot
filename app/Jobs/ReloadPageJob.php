<?php

namespace App\Jobs;

use App\Base\TelegramPageManager;
use App\DTO\Telegram\Callback\ChangePageDto;
use App\DTO\Telegram\PageDto;
use App\Models\Bot;
use App\Models\BotUser;
use App\Models\User;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\Exceptions\TelegramSDKException;

class ReloadPageJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @var Bot|mixed|null
     */
    private mixed $receiverBot;

    /**
     * Create a new job instance.
     */
    public function __construct(
        private readonly string  $callBackKey,
        private readonly User    $user,
        private readonly Bot     $bot,
        private readonly PageDto $pageDto,
    ) {
    }

    /**
     * @return void
     * @throws TelegramSDKException
     * @throws Exception
     */
    public function handle(): void
    {
        $botUser = BotUser::where('user_id', $this->user->id)->where('bot_id', $this->bot->id)->first();
        if (is_null($botUser)) {
            return;
        }
        list($dto, $pageClass, $callbackTypeEnum) = TelegramPageManager::parseCallbackData($botUser->last_state);
        if ($this->callBackKey != $pageClass->callBackKey) {
            return;
        }

        TelegramPageManager::getPageClass($this->callBackKey)
            ->process(
                user: $this->user,
                receiverBot: $this->receiverBot,
                pageDto: (new ChangePageDto())->setPage(self::class)->setId($this->pageDto->getId()),
                messageId: $botUser->menu_message_id
            );
    }
}
