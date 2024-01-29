<?php

use App\Enums\BulkMessageStatusEnum;
use App\Enums\BulkMessageTypeEnum;
use App\Enums\BulkMessageUserStatusEnum;

return [
    BulkMessageTypeEnum::All->value => 'تمامی کاربران',
    BulkMessageTypeEnum::BotUsers->value => 'کاربران بات',
    BulkMessageTypeEnum::ServerUsers->value => 'کاربران سرور',
];
