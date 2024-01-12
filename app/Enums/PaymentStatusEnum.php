<?php

namespace App\Enums;

enum PaymentStatusEnum: string
{
    case inProgress = 'in_progress';
    case waitToConfirm = 'wait_to_confirm';
    case accepted = 'accepted';
    case rejected = 'rejected';
    case canceled = 'canceled';
}
