<?php

namespace Database\Seeders;

use App\Models\Bot;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class InitialDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Bot::query()->firstOrCreate([
            'name' => 'بات ادمین',
            'username' => config('telegram.admin.bot_username'),
            'token' => config('telegram.admin.bot_token'),
            'welcome_message' => '',
            'is_active' => true
        ]);

    }
}
