<?php

namespace App\Jobs;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\Models\Bot;
use App\Models\User;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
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
        private readonly int     $progressPercentage,
    ) {
    }

    /**
     * @return void
     * @throws TelegramSDKException
     * @throws Exception
     */
    public function handle(): void
    {
        $receiverBot = $this->user->bot()->where('id', $this->bot->id)->first();
        if (is_null($receiverBot->pivot)) {
            return;
        }
        /** @var TelegramPage $pageClass */
        list($dto, $pageClass, $callbackTypeEnum) = TelegramPageManager::parseCallbackData($receiverBot->pivot->last_state);
        if ($this->callBackKey != $pageClass->callBackKey) {
            return;
        }
        $pageClass
            ->replyToSender(false)
            ->setProgressPercentage($this->progressPercentage)
            ->process(
                user: $this->user,
                receiverBot: $receiverBot,
                pageDto: $dto,
                messageId: $receiverBot->pivot->menu_message_id
            );
    }
}
