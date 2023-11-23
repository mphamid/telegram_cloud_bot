<?php

namespace App\DTO\Telegram;

use App\Base\TelegramPageManager;
use Exception;
use Illuminate\Support\Facades\Log;
use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setId(string $id)
 * @method string getPageKey()
 * @method string getId()
 */
class PageDto extends BaseDto
{
    private array $replaceArray = ['pageKey' => 'pk'];

    protected string $pageKey;
    protected ?string $id = null;

    protected function appendReplaceArray(array $newReplaceArray): void
    {
        $this->replaceArray = array_merge($this->replaceArray, $newReplaceArray);
    }

    /**
     * @return string
     */
    function toCallbackData(): string
    {
        $callbackType = preg_replace("/(?![A-Z])./", "", str_replace('Dto', '', (new \ReflectionClass(get_called_class()))->getShortName()));
        $callbackString = strtolower($callbackType) . ' ' . $this->toJson();
        if (strlen($callbackString) > 64) {
            Log::critical('Invalid Callback data : ' . $callbackString);
            $callbackString = 'disable';
        }
        return $callbackString;
    }

    /**
     * @return string
     */
    function toJson(): string
    {
        return json_encode($this->toArray());
    }

    /**
     * @return array
     */
    public function toArray(): array
    {
        return array_filter($this->array_replace_keys(parent::toArray(), $this->replaceArray));
    }

    /**
     * @param array $array
     * @param array $replacements
     * @param boolean $override
     * @return array
     */
    private function array_replace_keys(array $array, array $replacements, $override = false): array
    {
        foreach ($replacements as $old => $new) {
            if (is_int($new) || is_string($new)) {
                if (array_key_exists($old, $array)) {
                    if (array_key_exists($new, $array) && $override === false) {
                        continue;
                    }
                    $array[$new] = $array[$old];
                    unset($array[$old]);
                }
            }
        }
        return $array;
    }

    /**
     * @param string $classNameSpace
     * @return $this
     */
    public function setPage(string $classNameSpace): static
    {
        $callBackKey = array_search($classNameSpace, TelegramPageManager::$pages);
        if (empty($callBackKey)) {
            Log::critical('class (' . $classNameSpace . ') not register in page manager ,please register in AppServiceProvider');
            $callBackKey = 'MainMenu';
        }
        $this->pageKey = $callBackKey;
        return $this;
    }

    /**
     * @param string $callBackKey
     * @return $this
     */
    public function setPageKey(string $callBackKey): static
    {
        $this->pageKey = $callBackKey;
        return $this;
    }

    /**
     * @param array $data
     * @param bool $throwException
     * @return $this
     * @throws Exception
     */
    public function fromArray(array $data, bool $throwException = false): static
    {
        $replaceArray = array_flip($this->replaceArray);
        foreach ($data as $variableName => $value) {
            try {
                $methodName = 'set' . ucfirst($replaceArray[$variableName] ?? $variableName);
                $this->$methodName($value);
            } catch (Exception $exception) {
                if ($throwException) {
                    throw $exception;
                }
            }
        }
        return $this;
    }
}
