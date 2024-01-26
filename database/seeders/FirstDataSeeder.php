<?php

namespace Database\Seeders;

use App\Models\Bot;
use App\Models\Server;
use App\Models\User;
use Illuminate\Database\Seeder;
use Telegram\Bot\Laravel\Facades\Telegram;

class FirstDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $welcomeMessage = 'فروش ویژه سرویس های  وی پی ان🔥
بدون محدودیت کاربر در اتصال😎
پشتیبانی تا اخرین روز اتصال😍
با سرعت باورنکردنی🤩
متصل بر روی تمام اپراتور ها و نت های خانگی';
        $adminBot = Bot::query()->firstOrCreate([
            'name' => 'بات ادمین',
            'username' => config('telegram.admin.bot_username'),
            'token' => config('telegram.admin.bot_token'),
            'welcome_message' => '',
            'is_active' => true,
        ]);
        Telegram::bot(config('telegram.admin.bot_username'))
             ->setWebhook(['url' => config('telegram.base_url') . '/' . $adminBot->id . '/webhook']);
        $shopBot = Bot::query()->firstOrCreate([
            'name' => 'فروشگاه',
            'username' => 'ShopBasket_bot',
            'token' => '296267359:AAH-g9u7MffjxMm7Rh-eA-KtBGE902Tu_HI',
            'welcome_message' => $welcomeMessage,
            'is_active' => true,
        ]);
        Telegram::bot(config('telegram.admin.bot_username'))
            ->setWebhook(['url' => config('telegram.base_url') . '/' . $shopBot->id . '/webhook']);
        $cloudBot = Bot::query()->firstOrCreate([
            'name' => 'وی پی ا ن ابری',
            'username' => 'CloudFilterShekanBot',
            'token' => '6924378140:AAEof2RcxegTC4x3JY71thaLQt4kR6OxUPg',
            'welcome_message' => $welcomeMessage,
            'is_active' => true,
        ]);
        Telegram::bot(config('telegram.admin.bot_username'))
            ->setWebhook(['url' => config('telegram.base_url') . '/' . $cloudBot->id . '/webhook']);
        $hamidUser = User::create([
            'account_id' => 73901068,
            'username' => 'mphamid',
            'first_name' => 'Hamid',
            'last_name' => 'Mp',
        ]);
        $hamidUser2 = User::create([
            'account_id' => 1993085230,
            'username' => 'Insignificant1person',
            'first_name' => 'h',
            'last_name' => '',
        ]);
        $kasraUser = User::create([
            'account_id' => 5794133493,
            'username' => 'Kasradaraa',
            'first_name' => 'Kasra dara',
            'last_name' => '',
        ]);
        $shopBot->admins()->sync($hamidUser2);
        $cloudBot->admins()->sync($kasraUser);

        $shopBot->users()->sync([$hamidUser->id, $hamidUser2->id, $kasraUser->id]);

        $server = Server::create([
            'name' => 'آلمان',
            'show_title' => 'آلمان',
            'address' => 'http://testicloud.goatfromir.xyz',
            'port' => 8880,
            'username' => 'hamid',
            'password' => '!77Dm6852Gn#61Syv8\Z1bj4vc{{6WpM',
            'panel' => 'sanaei',
            'is_active' => true,
            'inbound_id' => 3,
            'payment_cycle' => '1073741824',
            'payment_price' => '100000',
        ]);
        $shopBot->servers()->sync($server);
        $cloudBot->servers()->sync($server);
    }
}
