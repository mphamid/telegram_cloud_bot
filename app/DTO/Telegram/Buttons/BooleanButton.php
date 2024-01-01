<?php

namespace App\DTO\Telegram\Buttons;

use App\DTO\Telegram\Callback\ChangeStatusDto;
use App\DTO\Telegram\PageDto;
use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setTitle(string $title)
 * @method $this setPage(PageDto $page)
 * @method $this setVariableName(string $variableName)
 * @method $this setVariableValue(string $variableName)
 * @method string getTitle()
 * @method PageDto getPage()
 * @method string getVariableName()
 * @method string getVariableValue()
 */
class BooleanButton extends BaseDto
{
    protected string $title;

    protected PageDto $page;

    protected string $variableName;

    protected ?string $variableValue = null;

    private bool $forceHideValueButton = false;

    public function forceHideValue($is_force = true): static
    {
        $this->forceHideValueButton = $is_force;

        return $this;
    }

    public function render(): array
    {
        $dto = (new ChangeStatusDto())
            ->setPageKey($this->page->getPageKeyWithPageNumber())
            ->setId($this->page->getId())
            ->setVariableName($this->variableName)
            ->setValue(!$this->variableValue);
        if (!$this->forceHideValueButton) {
            $returnArray[] = ['text' => $this->variableValue ? __('telegram.active') : __('telegram.inactive'), 'callback_data' => $dto->toCallbackData()];
        }
        $returnArray[] = ['text' => $this->title . ($this->forceHideValueButton ? '' : ' :'), 'callback_data' => $dto->toCallbackData()];

        return $returnArray;
    }
}
