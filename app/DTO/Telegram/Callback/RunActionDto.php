<?php

namespace App\DTO\Telegram\Callback;

use App\DTO\Telegram\PageDto;
use Exception;


/**
 * @method $this setActionName(string $actionName)
 * @method string getActionName()
 * @method $this setValue(string $value)
 * @method string getValue()
 */
class RunActionDto extends PageDto
{
    protected string $actionName;
    protected ?string $value = null;

    public function __construct(array $dataArray = null, bool $throwException = false)
    {
        $this->appendReplaceArray(['actionName' => 'an', 'value' => 'v']);
        parent::__construct($dataArray, $throwException);
    }


    /**
     * @param array $data
     * @param bool $throwException
     * @return $this
     * @throws Exception
     */
    public function fromArray(array $data, bool $throwException = false): static
    {
        $this->setPageKey($data[1]);
        $this->setId($data[2]);
        $this->setActionName($data[3]);
        $this->setValue($data[4]);
        return $this;
    }

    /**
     * @return string
     */
    public function toData(): string
    {
        return implode('|', [$this->getPageKey(), $this->getId(), $this->getActionName(), $this->getValue()]);
    }
}
