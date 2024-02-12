<?php

namespace App\Console\Commands;

use App\Models\Bot;
use Illuminate\Console\Command;
use Telegram\Bot\Laravel\Facades\Telegram;

class RegisterCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:register';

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
        $bot = Bot::query()->where('username', config('telegram.admin.bot_username'))->first();
        Telegram::bot(config('telegram.admin.bot_username'))
            ->deleteWebhook();
        $response = Telegram::bot(config('telegram.admin.bot_username'))
            ->setWebhook(['url' => config('telegram.base_url') . '/' . $bot->id . '/webhook']);

        $this->info(json_encode($response));
    }
}
