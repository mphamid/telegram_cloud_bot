<?php

namespace App\Providers;

use App\Base\TelegramPageManager;
use App\Models\Bot;
use App\Services\Account\AccountRepository;
use App\Services\Account\AccountService;
use App\Services\Wallet\WalletRepository;
use App\Services\Wallet\WalletService;
use App\Telegram\Admin\AdminMainMenuPage;
use App\Telegram\Admin\BotManagement\BotConnectionPage;
use App\Telegram\Admin\BotManagement\BotConnectToServerPage;
use App\Telegram\Admin\BotManagement\BotCreditListPage;
use App\Telegram\Admin\BotManagement\BotDisconnectServerPage;
use App\Telegram\Admin\BotManagement\BotListPage;
use App\Telegram\Admin\BotManagement\BotShowCreditPage;
use App\Telegram\Admin\BotManagement\BotShowPage;
use App\Telegram\Admin\BotManagement\BotWelcomeMessagePage;
use App\Telegram\Admin\ServerManagement\ServerListPage;
use App\Telegram\Admin\ServerManagement\ServerShowPage;
use App\Telegram\Admin\UserManagement\SearchUserPage;
use App\Telegram\Admin\UserManagement\UserManagementPage;
use App\Telegram\Admin\UserManagement\UserPaymentPage;
use App\Telegram\Admin\UserManagement\UserShowPage;
use App\Telegram\Client\Account\AccountListPage;
use App\Telegram\Client\Account\AccountShowPage;
use App\Telegram\Client\Buy\ConfirmBuyAccountPage;
use App\Telegram\Client\Buy\SelectServerPage;
use App\Telegram\Client\ClientMainMenuPage;
use App\Telegram\Client\UserWalletPage;
use App\Telegram\Reseller\ResellerMainMenuPage;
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
        $this->app->singleton(AccountRepository::class, AccountService::class);
        $this->app->singleton(WalletRepository::class, WalletService::class);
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
        // Admin Pages
        TelegramPageManager::register(AdminMainMenuPage::class);
        TelegramPageManager::register(BotListPage::class);
        TelegramPageManager::register(BotShowPage::class);
        TelegramPageManager::register(BotWelcomeMessagePage::class);
        TelegramPageManager::register(BotConnectionPage::class);
        TelegramPageManager::register(BotConnectToServerPage::class);
        TelegramPageManager::register(BotDisconnectServerPage::class);
        TelegramPageManager::register(BotCreditListPage::class);
        TelegramPageManager::register(BotShowCreditPage::class);
        TelegramPageManager::register(ServerListPage::class);
        TelegramPageManager::register(ServerShowPage::class);
        TelegramPageManager::register(UserManagementPage::class);
        TelegramPageManager::register(SearchUserPage::class);
        TelegramPageManager::register(UserShowPage::class);
        TelegramPageManager::register(UserPaymentPage::class);

        // Client Pages
        TelegramPageManager::register(ClientMainMenuPage::class);
        TelegramPageManager::register(SelectServerPage::class);
        TelegramPageManager::register(ConfirmBuyAccountPage::class);
        TelegramPageManager::register(UserWalletPage::class);
        TelegramPageManager::register(AccountListPage::class);
        TelegramPageManager::register(AccountShowPage::class);

        // Reseller Pages
        TelegramPageManager::register(ResellerMainMenuPage::class);

    }


}
