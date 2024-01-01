<?php

namespace App\Jobs;

use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Telegram\Bot\Laravel\Facades\Telegram;

class TelegramDeleteMessageJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(private string $botUsername, private string $chatId, private ?string $messageId)
    {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if (is_null($this->messageId)) {
            return;
        }
        try {
            Telegram::bot($this->botUsername)->deleteMessage([
                'chat_id' => $this->chatId,
                'message_id' => $this->messageId,
            ]);
        } catch (Exception $exception) {

        }
    }
}
