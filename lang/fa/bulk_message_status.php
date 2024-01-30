<?php

use App\Enums\BulkMessageStatusEnum;
use App\Enums\BulkMessageUserStatusEnum;

return [
    BulkMessageStatusEnum::Init->value => 'ارسال نشده',
    BulkMessageStatusEnum::Prepare->value => 'در حال آماده سازی',
    BulkMessageStatusEnum::Sending->value => 'در حال ارسال',
    BulkMessageStatusEnum::Completed->value => 'اتمام ارسال',
    BulkMessageUserStatusEnum::Success->value => 'ارسال موفق',
    BulkMessageUserStatusEnum::Failed->value => 'ارسال ناموفق',
];
