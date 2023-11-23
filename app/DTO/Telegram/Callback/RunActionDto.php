<?php

namespace App\DTO\Telegram\Callback;

use App\DTO\Telegram\PageDto;


/**
 * @method $this setActionName(string $actionName)
 * @method string getActionName()
 */
class RunActionDto extends PageDto
{
    protected string $actionName;
    public function __construct(array $dataArray = null, bool $throwException = false)
    {
        $this->appendReplaceArray(['actionName' => 'an']);
        parent::__construct($dataArray, $throwException);
    }
}
