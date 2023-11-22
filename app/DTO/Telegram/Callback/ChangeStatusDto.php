<?php

namespace App\DTO\Telegram\Callback;

use App\Base\CallbackBaseDto;


/**
 * @method $this setVariableName(string $variableName)
 * @method $this setValue(string $value)
 * @method string getVariableName()
 * @method string getValue()
 */
class ChangeStatusDto extends CallbackBaseDto
{
    protected string $variableName;
    protected ?string $value = null;

    public function __construct(array $dataArray = null, bool $throwException = false)
    {
        $this->appendReplaceArray(['variableName' => 'vn', 'value' => 'v']);
        parent::__construct($dataArray, $throwException);
    }
}
