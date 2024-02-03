<?php

namespace App\Jobs;

use App\Enums\BulkMessageStatusEnum;
use App\Enums\BulkMessageUserStatusEnum;
use App\Models\BulkMessageUser;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Telegram\Bot\Laravel\Facades\Telegram;
use Throwable;

class BulkSendJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    private ?BulkMessageUser $bulkMessageUser;

    /**
     * Create a new job instance.
     */
    public function __construct(string $receiverUserId)
    {
        $this->bulkMessageUser = BulkMessageUser::query()
            ->with(['user', 'bot', 'bulkMessage'])
            ->where('id', $receiverUserId)
            ->first();
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if (empty($this->bulkMessageUser)) {
            return;
        }
        try {
            $message = Telegram::bot($this->bulkMessageUser->bot->username)->sendMessage([
                'chat_id' => $this->bulkMessageUser->user->account_id,
                'parse_mode' => 'HTML',
                'text' => $this->bulkMessageUser->bulkMessage->text
            ]);
            $this->bulkMessageUser->status = BulkMessageUserStatusEnum::Success;
            $this->bulkMessageUser->message_id = $message->get('message_id');
        } catch (Throwable $exception) {
            $this->bulkMessageUser->status = BulkMessageUserStatusEnum::Failed;
        }
        $this->bulkMessageUser->save();
        $bulkMessageRow = $this->bulkMessageUser->bulkMessage;
        $totalMessages = $bulkMessageRow->receiverUser()->count();
        $initMessages = $bulkMessageRow->receiverUser()->where('status', BulkMessageUserStatusEnum::Init->value)->count();
        if ($initMessages == 0) {
            $bulkMessageRow->status = BulkMessageStatusEnum::Completed;
            $bulkMessageRow->progress = 100;
        } else {
            $bulkMessageRow->progress = (($totalMessages - $initMessages) / $totalMessages) * 100;
        }
        $bulkMessageRow->save();
    }
}
