<?php

namespace App\DTO\Telegram\Callback;

use App\DTO\Telegram\PageDto;
use Exception;


class ChangePageDto extends PageDto
{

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
        return $this;
    }

    public function toData(): string
    {
        return implode('|', [$this->getPageKey(), $this->getId()]);
    }
}
