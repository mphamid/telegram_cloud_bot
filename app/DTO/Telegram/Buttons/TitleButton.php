<?php

namespace App\DTO\Telegram\Buttons;

use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setTitle(string $title)
 * @method $this setMessage(?string $page)
 * @method string getTitle()
 * @method ?string getMessage()
 */
class TitleButton extends BaseDto
{
    protected string $title;
    protected ?string $message = null;

    public function render(): array
    {
        return ['text' => $this->title, 'callback_data' => $this->message ?? $this->title];
    }
}
