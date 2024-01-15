<?php

use App\Enums\ServerStatusEnum;

return [
    ServerStatusEnum::Active->value => '✅ فعال',
    ServerStatusEnum::Deactivate->value => '❌ غیر فعال',
    ServerStatusEnum::Disable->value => '⛔️ مسدود',
    ServerStatusEnum::WrongData->value => '❗️ اطلاعات اشتباه',
    ServerStatusEnum::TimeOut->value => '⌛️بدون پاسخ',
];
