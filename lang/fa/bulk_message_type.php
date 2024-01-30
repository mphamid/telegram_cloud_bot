<?php

use App\Enums\BulkMessageTypeEnum;

return [
    BulkMessageTypeEnum::All->value => 'تمامی کاربران',
    BulkMessageTypeEnum::BotUsers->value => 'کاربران بات',
    BulkMessageTypeEnum::ServerUsers->value => 'کاربران سرور',
];
