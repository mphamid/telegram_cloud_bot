<?php

namespace App\DTO\Telegram;

use App\Models\Bot;
use App\Models\User;
use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setId(string|null $id)
 * @method $this setValue(string|null $value)
 * @method $this setUser(User $user)
 * @method $this setReceiverBot(Bot $receiverBot)
 * @method $this setCallbackQueryId(string|null $callbackQueryId)
 * @method string|null getId()
 * @method string|null getValue()
 * @method User getUser()
 * @method Bot getReceiverBot()
 * @method string|null getCallbackQueryId()
 */
class RunActionRequestDto extends BaseDto
{
    protected User $user;
    protected Bot $receiverBot;
    protected string|null $id = null;
    protected string|null $value = null;
    protected string|null $callbackQueryId = null;

}
