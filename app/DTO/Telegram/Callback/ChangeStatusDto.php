<?php

namespace App\DTO\Telegram\Callback;

use App\DTO\Telegram\PageDto;


/**
 * @method $this setVariableName(string $variableName)
 * @method $this setValue(string $value)
 * @method string getVariableName()
 * @method string getValue()
 */
class ChangeStatusDto extends PageDto
{
    protected string $variableName;
    protected ?string $value = null;

    public function __construct(array $dataArray = null, bool $throwException = false)
    {
        $this->appendReplaceArray(['variableName' => 'vn', 'value' => 'v']);
        parent::__construct($dataArray, $throwException);
    }
}
