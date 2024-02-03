<?php

namespace App\Console\Commands;

use App\Models\BulkMessageUser;
use Exception;
use Illuminate\Console\Command;
use Telegram\Bot\Laravel\Facades\Telegram;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\text;

class DeleteBulkMessageCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:delete-bulk-message';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete bulk message';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $messageId = text('Please enter message id:');
        $query = BulkMessageUser::where('bulk_message_id', $messageId)->whereNotNull('message_id');
        $bulkMessageUserCount = $query->count();
        $progress = $this->output->createProgressBar($bulkMessageUserCount);
        $confirm = confirm('Number of message must be deleted : ' . $bulkMessageUserCount, true);
        if (!$confirm) {
            return;
        }
        $query->with(['bot', 'user'])->chunk('100', function ($messages) use ($progress) {
            foreach ($messages as $message) {
                try {
                    Telegram::bot($message->bot->username)->deleteMessage([
                        'chat_id' => $message->user->account_id,
                        'message_id' => $message->message_id,
                    ]);
                } catch (Exception $exception) {

                }
                $message->message_id = null;
                $message->save();
                usleep(5000);
                $progress->advance();
            }
        });

    }
}
