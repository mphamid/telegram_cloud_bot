<?php

namespace App\DTO\Telegram\Callback;

use App\Base\CallbackBaseDto;


/**
 * @method $this setActionName(string $actionName)
 * @method string getActionName()
 */
class RunActionDto extends CallbackBaseDto
{
    protected string $actionName;
    public function __construct(array $dataArray = null, bool $throwException = false)
    {
        $this->appendReplaceArray(['actionName' => 'an']);
        parent::__construct($dataArray, $throwException);
    }
}
