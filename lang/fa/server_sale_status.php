<?php

use App\Enums\ServerSaleStatusEnum;

return [
    ServerSaleStatusEnum::Active->value => '✅ فعال',
    ServerSaleStatusEnum::Deactivate->value => '❌ غیر فعال',
];
