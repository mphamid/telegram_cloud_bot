<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Telegram\Bot\Laravel\Facades\Telegram;

class CheckWebhookCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:check-webhook';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $webhookInfo = Telegram::bot(config('telegram.admin.bot_username'))->getWebhookInfo();
        dd($webhookInfo->toArray());
        //        $this->table(array_keys($webhookInfo->toArray()),[$webhookInfo->toArray()]);
    }
}
