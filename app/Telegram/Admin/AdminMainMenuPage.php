<?php

namespace App\Telegram\Admin;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\Models\User;
use App\Telegram\Admin\BotManagement\BotListPage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AdminMainMenuPage extends TelegramPage
{
    public string $callBackKey = "AdminMainMenu";
    protected array $variables = ['testVariable' => 'لطفا اطلاعات مورد نظر را وارد کنید'];

    protected function replyMessage(): string
    {
        return 'به مدیریت ربات وی پی ان خوش آمدید';
    }

    protected function keyboard()
    {
        return $this->inlineKeyboard([
            TelegramPageManager::makeBooleanKey('وضعیت', boolval(Cache::get('booleanVariable')), AdminMainMenuPage::class, 'booleanVariable'),
            TelegramPageManager::makePromptKey('ورود اطلاعات', AdminMainMenuPage::class, 'testVariable'),
            TelegramPageManager::makePromptKey('نام ربات', AdminMainMenuPage::class, 'testVariable','مدیریت vpn'),
            [TelegramPageManager::makeChangePageKey('لیست ربات ها', BotListPage::class,'testParam')]
        ]);
    }

    public function setVariable(User $user, $connectedBot, string $variableName, ?string $value): bool
    {
        Cache::put($variableName, $value);
        Log::debug('set variable ' . $variableName . ' = ' . $value . ' in page admin main menu');
        return true;
    }
}
