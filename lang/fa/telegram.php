<?php

use App\Enums\OrderStatusEnum;
use App\Enums\ServerSelectionType;

return [
    'exception_message' => 'خطایی در عملکر سرویس پیش آمده لطفا با پشتیبانی تماس بگیرید',
    'cancel_button' => '❗️ انصراف',
    'admin_access_denied' => 'حساب کاربری شما مجاز به استفاده از این بات نیست',
    'only_private_message' => 'این بات فقط به صورت پیام خصوصی کارآیی دارد.',
    'disable_bot' => 'این بات در حال حاضر قادر به سرویس دهی نیست',
    'user_deactivate' => 'دسترسی حساب کاربری شما به این بات محدود شده',
    'back_to_menu' => 'در حال بازگشت به منو',
    'back_to_bot_list' => 'بازگشت به لیست بات ها',
    'please_enter_value' => 'لطفا متن خود را وارد کنید',
    'bandwidth_alert' => 'اعتبار حساب کاربری شما رو به اتمام است لطفا حساب کاربری خودتون رو شارژ کنید، در صورت عدم شارژ حساب وی پی ان شما مسدود خواهد شد',
    'block_alert' => 'یکی از اکانت های شما به دلیل عدم موجودی مسدود شد ، اکانت مورد نظر بعد از شارژ کردن کیف پول به صورت اتوماتیک فعال خواهد شد',
    'active' => '✅ فعال',
    'inactive' => '❌ غیر فعال',
    'doing' => 'کردن',
    'photo_not_valid' => 'امکان ثبت تصویر در این وضعیت وجود ندارد',
    'change_parameter_success_alert' => '✅ پارامتر مورد نظر با موفقیت تغییر کرد',
    'change_parameter_error_alert' => '❌ خطایی در زمان اعمال تغییرات رخ داد',
    'please_register_page' => '❌ خطایی در ثبت صفحه اتفاق افتاده است ، لطفا با پشتیبانی تماس بگیرید',
    'access_denied' => 'متاسفانه شما دسترسی به انجام این عملیات ندارید در صورت تکرار لطفا دستور /start را اجرا کنید',
    'user_insufficient_balance' => 'موجودی حساب شما برای شارژ حساب کافی نیست ، در صورتی که میخواهید از اکانت استفاده کنید حساب کاربری خود را شارژ کنید',
    'timeout_alert' => 'متاسفانه امکان دسترسی به سرور شما مقدور نیست لطفا وضعیت سرور را بررسی نمایید',
    'timeout_retry_alert' => 'به صورت اتوماتیک بعد از مدت کوتاهی مجدد برای برقراری ارتباط تلاش خواهیم کرد',
    'timeout_disable_alert' => 'در صورتی که قادر به ارائه سروری نیستید لطفا وضعیت سرور را به حالت غیر فعال تغییر دهید در غیر اینصورت این پیام تکرار خواهد شد',
    'order_status' => [
        OrderStatusEnum::Pending->value => 'در انتظار تایید',
        OrderStatusEnum::ServerUnavaileble->value => 'در انتظار برقراری ارتباط با سرور',
        OrderStatusEnum::InsufficientBalance->value => 'در انتظار تامین اعتبار',
        OrderStatusEnum::Paid->value => 'پرداخت شده',
    ],
    'server_selection_type' => [
        ServerSelectionType::Manual->value => 'انتخاب توسط کاربر',
        ServerSelectionType::RoundRobin->value => 'انتخاب چرخشی(در صورت وجود چند سرور)',
    ],
];
