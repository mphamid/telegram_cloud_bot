<?php

namespace App\Providers;

use App\Base\TelegramPageManager;
use App\Models\Bot;
use App\Telegram\Admin\AdminMainMenuPage;
use App\Telegram\Admin\BotManagement\BotConnectionPage;
use App\Telegram\Admin\BotManagement\BotConnectToServerPage;
use App\Telegram\Admin\BotManagement\BotDisconnectServerPage;
use App\Telegram\Admin\BotManagement\BotListPage;
use App\Telegram\Admin\BotManagement\BotShowPage;
use App\Telegram\Admin\ServerManagement\ServerListPage;
use App\Telegram\Admin\ServerManagement\ServerShowPage;
use App\Telegram\Client\Pages\Buy\SelectServerPage;
use App\Telegram\Client\Pages\MainMenuPage;
use App\Telegram\Client\Pages\UserWalletPage;
use Exception;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * @return void
     * @throws Exception
     */
    public function boot(): void
    {
        $this->loadBotConfiguration();
        $this->registerTelegramPages();
    }

    /**
     * @return void
     */
    private function loadBotConfiguration(): void
    {
        if (!Schema::hasTable('bots')) {
            return;
        }
        $allBots = Bot::all();
        $botArray = [];
        foreach ($allBots as $bot) {
            $botArray[$bot->username] = [
                'token' => $bot->token,
                'certificate_path' => config('telegram.certificate_path'),
            ];
        }
        Config::set('telegram.bots', $botArray);
    }

    /**
     * @return void
     * @throws Exception
     */
    private function registerTelegramPages(): void
    {
        TelegramPageManager::register(AdminMainMenuPage::class);
        TelegramPageManager::register(MainMenuPage::class);
        TelegramPageManager::register(SelectServerPage::class);
        TelegramPageManager::register(BotListPage::class);
        TelegramPageManager::register(BotShowPage::class);
        TelegramPageManager::register(BotConnectionPage::class);
        TelegramPageManager::register(BotConnectToServerPage::class);
        TelegramPageManager::register(BotDisconnectServerPage::class);
        TelegramPageManager::register(ServerListPage::class);
        TelegramPageManager::register(ServerShowPage::class);
        TelegramPageManager::register(UserWalletPage::class);
    }


}
