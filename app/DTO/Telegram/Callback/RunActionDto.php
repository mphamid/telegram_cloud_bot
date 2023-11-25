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
        return $this;
    }

    /**
     * @return string
     */
    public function toData(): string
    {
        return implode('|', [$this->getPageKey(), $this->getId(), $this->getActionName()]);
    }
}
