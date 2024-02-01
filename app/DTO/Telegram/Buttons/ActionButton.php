<?php

namespace App\DTO\Telegram\Buttons;

use App\DTO\Telegram\Callback\RunActionDto;
use App\DTO\Telegram\PageDto;
use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setTitle(string $title)
 * @method $this setPage(PageDto $page)
 * @method $this setActionName(string $actionName)
 * @method string getTitle()
 * @method PageDto getPage()
 * @method string getActionName()
 * @method $this setValue(string $value)
 * @method string getValue()
 */
class ActionButton extends BaseDto
{
    protected ?string $title;

    protected PageDto $page;

    protected string $actionName;

    protected ?string $value = null;

    public function render(): array
    {
        $text = empty($this->title) ? '--' : $this->title;
        $dto = (new RunActionDto())
            ->setPageKey($this->page->getPageKeyWithPageNumber())
            ->setId($this->page->getId())
            ->setActionName($this->actionName)
            ->setValue($this->value);
        $returnArray[] = ['text' => $text, 'callback_data' => $dto->toCallbackData()];

        return $returnArray;
    }
}
