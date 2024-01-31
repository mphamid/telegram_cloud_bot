<?php

namespace App\Jobs;

use App\Enums\BulkMessageStatusEnum;
use App\Enums\BulkMessageTypeEnum;
use App\Models\BotUser;
use App\Models\BulkMessage;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PrepareBulkSendJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    private ?BulkMessage $bulkMessage;

    /**
     * Create a new job instance.
     */
    public function __construct(string $bulkMessageId)
    {
        $this->bulkMessage = BulkMessage::where('id', $bulkMessageId)
            ->where('status', BulkMessageStatusEnum::Prepare->value)->first();
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if (is_null($this->bulkMessage)) {
            Log::error("PrepareBulkSendJob : Can't prepare send bulk message (bulk message not found)");
            return;
        }
        if ($this->bulkMessage->type == BulkMessageTypeEnum::All) {
            $messageCount = 0;
            $delaySecond = 10;
            $messagePerSecond = 30;
            $runTime = Carbon::now()->addSeconds($delaySecond);
            BotUser::query()->where('is_active', true)->orderBy('user_id')
                ->chunk(500, function ($botUsers) use ($messageCount, $messagePerSecond, $runTime) {
                    foreach ($botUsers as $botUser) {
                        $receiverUser = $this->bulkMessage->receiverUser()->create([
                            'bot_id' => $botUser->bot_id,
                            'user_id' => $botUser->user_id,
                        ]);
                        if (fmod($messageCount, $messagePerSecond) == 0) {
                            $runTime->addSecond();
                        }
                        dispatch(new BulkSendJob($receiverUser->id))->delay($runTime)->onQueue('bulkSend');
                        $messageCount++;
                    }
                });
            $this->bulkMessage->status = BulkMessageStatusEnum::Sending;
            $this->bulkMessage->send_date = Carbon::now()->format('Y-m-d H:i:s');
            $this->bulkMessage->save();
        } else {
            Log::error("PrepareBulkSendJob : Send type not supported");
        }
    }
}
