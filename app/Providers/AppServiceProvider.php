<?php

namespace App\Providers;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\Services\Account\AccountRepository;
use App\Services\Account\AccountService;
use App\Services\Wallet\WalletRepository;
use App\Services\Wallet\WalletService;
use Exception;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use ReflectionClass;
use Symfony\Component\Finder\Finder;

class AppServiceProvider extends ServiceProvider
{
    /**
     * @throws Exception
     */
    public function boot(): void
    {
        $this->app->booted(function () {
            loadBotConfiguration();
            $this->registerTelegramPages();
        });
    }

    /**
     * @throws Exception
     */
    private function registerTelegramPages(): void
    {
        $namespace = $this->app->getNamespace();
        foreach ((new Finder())->in(app_path('Telegram'))->files() as $file) {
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

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AccountRepository::class, AccountService::class);
        $this->app->singleton(WalletRepository::class, WalletService::class);
    }
}
