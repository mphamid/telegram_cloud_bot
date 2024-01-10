<?php

namespace App\DTO\Telegram;

use App\DTO\Telegram\Callback\PromptQuestionDto;
use App\Models\Bot;
use App\Models\User;
use Illuminate\Support\Collection;
use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setId(string|null $id)
 * @method $this setPhotos(Collection $value)
 * @method $this setUser(User $user)
 * @method $this setReceiverBot(Bot $receiverBot)
 * @method $this setCallbackQueryId(string|null $callbackQueryId)
 * @method $this setPromptQuestionDto(PromptQuestionDto $dto)
 * @method string|null getId()
 * @method Collection getPhotos()
 * @method User getUser()
 * @method Bot getReceiverBot()
 * @method string|null getCallbackQueryId()
 * @method PromptQuestionDto getPromptQuestionDto()
 */
class SendPhotoRequestDto extends BaseDto
{
    protected User $user;

    protected Bot $receiverBot;

    protected ?string $id = null;

    protected Collection $photos;
    protected PromptQuestionDto $promptQuestionDto;

    protected ?string $callbackQueryId = null;
}
