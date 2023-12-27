<?php

namespace App\Providers;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\Models\Bot;
use App\Services\Account\AccountRepository;
use App\Services\Account\AccountService;
use App\Services\Wallet\WalletRepository;
use App\Services\Wallet\WalletService;
use Exception;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use ReflectionClass;
use Symfony\Component\Finder\Finder;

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
        $this->app->booted(function () {
            $this->loadBotConfiguration();
            $this->registerTelegramPages();
        });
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
            ];
            Log::debug('register configuration bot '.$bot->username);
        }
        Config::set('telegram.bots', $botArray);
    }

    /**
     * @return void
     * @throws Exception
     */
    private function registerTelegramPages(): void
    {
        $namespace = $this->app->getNamespace();
        foreach ((new Finder)->in(app_path('Telegram'))->files() as $file) {
            $pageClass = $namespace . str_replace(
                    ['/', '.php'],
                    ['\\', ''],
                    Str::after($file->getRealPath(), realpath(app_path()) . DIRECTORY_SEPARATOR)
                );
            if (is_subclass_of($pageClass, TelegramPage::class) &&
                !(new ReflectionClass($pageClass))->isAbstract()) {
                TelegramPageManager::register($pageClass);
            }
        }
    }
}
